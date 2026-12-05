<?php

namespace NovaPlugin\Livres;

use App\Models\User;
use App\Plugins\PluginSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use NovaPlugin\Livres\Mails\ReservationMail;
use NovaPlugin\Livres\Models\Book;
use NovaPlugin\Livres\Models\Catalog;
use NovaPlugin\Livres\Models\Copy;
use NovaPlugin\Livres\Models\Loan;
use NovaPlugin\Livres\Models\RoleLimit;

/**
 * Regles des prets. En ligne, chacun reserve un livre disponible, dans sa limite, sans suspension ni retard (si le
 * reglage le demande) ; il a `pickup_days` jours pour venir le chercher. Le personnel prete directement, comme il
 * reserve un creneau pour quelqu'un : sans limite ni blocage, seulement s'il reste un livre. Chaque operation verrouille
 * le livre : deux demandes simultanees ne pretent pas le dernier deux fois.
 */
class Lending
{
    public const ID = 'livres';

    public function __construct(private PluginSettings $settings) {}

    /** Livres en meme temps (prets et reservations en cours) pour ce compte. */
    public function limitFor(User $user): int
    {
        return RoleLimit::find($user->role_id)?->max_books ?? $this->defaultLimit();
    }

    /** Limite des roles qui n'en ont pas de propre (reglage de l'extension). */
    public function defaultLimit(): int
    {
        return (int) $this->settings->get(self::ID, 'max_par_defaut');
    }

    public function activeCount(User $user): int
    {
        return Loan::where('user_id', $user->id)->active()->count();
    }

    public function hasOverdue(User $user): bool
    {
        return Loan::where('user_id', $user->id)->overdue()->exists();
    }

    /** Pourquoi ce compte ne peut pas reserver ce livre en ligne (null : il peut). */
    public function refusal(User $user, Book $book, Catalog $catalog): ?string
    {
        return $this->accountRefusal($user, $catalog) ?? $this->bookRefusal($book, $catalog, $this->heldBookIds($user));
    }

    /** Ce qui empeche ce compte de reserver dans ce catalogue, quel que soit le livre (calcule une fois par page). */
    public function accountRefusal(User $user, Catalog $catalog): ?string
    {
        return match (true) {
            ! $catalog->isOpen() || ! $catalog->isOnline() => 'Ce livre ne se réserve pas en ligne : demandez-le sur place.',
            ! $user->is_active || $user->activeBan() !== null => 'Votre compte est suspendu.',
            $this->settings->get(self::ID, 'bloquer_retard') && $this->hasOverdue($user) => 'Rendez d\'abord le livre en retard.',
            $this->activeCount($user) >= $this->limitFor($user) => 'Limite atteinte.',
            default => null,
        };
    }

    /** @param  list<int>  $held  livres que le compte a deja (`heldBookIds`) */
    public function bookRefusal(Book $book, Catalog $catalog, array $held): ?string
    {
        return match (true) {
            in_array($book->id, $held, true) => 'Vous avez déjà ce livre.',
            $book->available($catalog) < 1 => 'Indisponible.',
            default => null,
        };
    }

    /** @return list<int> livres reserves ou empruntes par ce compte */
    public function heldBookIds(User $user): array
    {
        return Loan::where('user_id', $user->id)->active()->pluck('book_id')->all();
    }

    /** Reservation en ligne par la personne elle-meme. */
    public function reserve(User $user, Book $book): Loan
    {
        $loan = DB::transaction(function () use ($user, $book) {
            $book = $this->lock($book);
            $catalog = Catalog::for($book->resource);
            if ($reason = $this->refusal($user, $book, $catalog)) {
                throw new LendingRefused($reason);
            }

            return Loan::create(['book_id' => $book->id, 'user_id' => $user->id, 'status' => Loan::RESERVED,
                'pickup_until' => today()->addDays($catalog->pickup_days)]);
        });
        $this->mailReservation($loan);

        return $loan;
    }

    /** Pret enregistre par le personnel (le livre est remis tout de suite). */
    public function lend(User $user, Book $book, ?string $copyCode): Loan
    {
        return DB::transaction(function () use ($user, $book, $copyCode) {
            $book = $this->lock($book);
            $catalog = Catalog::for($book->resource);
            if (! $catalog->isOpen()) {
                throw new LendingRefused('Le catalogue de cette ressource est fermé.');
            }
            if (in_array($book->id, $this->heldBookIds($user), true)) {
                throw new LendingRefused('Cette personne a déjà ce livre (ou l\'a réservé).');
            }
            if ($book->available($catalog) < 1) {
                throw new LendingRefused('Plus aucun exemplaire disponible.');
            }

            return Loan::create(['book_id' => $book->id, 'user_id' => $user->id, 'status' => Loan::BORROWED,
                'copy_id' => $this->pickCopy($book, $catalog, $copyCode)?->id, 'borrowed_at' => now(),
                'due_on' => today()->addDays($catalog->loan_days)]);
        });
    }

    /** Le livre reserve est venu etre cherche. */
    public function handOver(Loan $loan, ?string $copyCode): void
    {
        DB::transaction(function () use ($loan, $copyCode) {
            $book = $this->lock($loan->book);
            $loan->refresh();
            if (! $loan->isReserved()) {
                throw new LendingRefused('Cette réservation n\'est plus en cours.');
            }
            $catalog = Catalog::for($book->resource);
            $loan->update(['status' => Loan::BORROWED, 'copy_id' => $this->pickCopy($book, $catalog, $copyCode)?->id,
                'borrowed_at' => now(), 'due_on' => today()->addDays($catalog->loan_days)]);
        });
    }

    public function giveBack(Loan $loan): void
    {
        $this->end($loan, Loan::BORROWED, Loan::RETURNED);
    }

    public function cancel(Loan $loan): void
    {
        $this->end($loan, Loan::RESERVED, Loan::CANCELLED);
    }

    /** Une duree de pret de plus, comptee a partir d'aujourd'hui ou de la date prevue si elle est plus loin. */
    public function extend(Loan $loan): void
    {
        if (! $loan->isBorrowed()) {
            throw new LendingRefused('Ce livre n\'est pas emprunté.');
        }
        $from = $loan->due_on->gt(today()) ? $loan->due_on : today();
        $loan->update(['due_on' => $from->copy()->addDays(Catalog::for($loan->book->resource)->loan_days),
            'reminded_at' => null, 'overdue_mailed_at' => null]);
    }

    private function end(Loan $loan, string $from, string $to): void
    {
        $updated = Loan::whereKey($loan->id)->where('status', $from)->update(['status' => $to, 'ended_at' => now()]);
        if ($updated === 0) {
            throw new LendingRefused('Ce prêt a déjà changé : rechargez la page.');
        }
        $loan->refresh();
    }

    private function lock(Book $book): Book
    {
        return Book::whereKey($book->id)->lockForUpdate()->withStock()->firstOrFail();
    }

    /** Exemplaire remis : celui dont le code est saisi, sinon le premier libre (gestion par exemplaires seulement). */
    private function pickCopy(Book $book, Catalog $catalog, ?string $code): ?Copy
    {
        if (! $catalog->byCopies()) {
            return null;
        }
        $out = Loan::where('book_id', $book->id)->where('status', Loan::BORROWED)->whereNotNull('copy_id')->pluck('copy_id');
        $free = $book->copies()->whereNotIn('id', $out);
        $code = trim((string) $code);
        if ($code === '') {
            return $free->first() ?? throw new LendingRefused('Aucun exemplaire libre.');
        }

        return $free->where('code', $code)->first()
            ?? throw new LendingRefused("L'exemplaire « {$code} » n'existe pas pour ce livre ou est déjà prêté.");
    }

    private function mailReservation(Loan $loan): void
    {
        if (! $loan->user->wantsMail('livres.reservation')) {
            return;
        }
        try {
            Mail::to($loan->user->email)->send(new ReservationMail($loan));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
