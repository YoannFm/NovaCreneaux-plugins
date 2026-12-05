<?php

namespace NovaPlugin\Livres\Http;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\RequestText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use NovaPlugin\Livres\Lending;
use NovaPlugin\Livres\LendingRefused;
use NovaPlugin\Livres\Models\Book;
use NovaPlugin\Livres\Models\Loan;

/**
 * Prets dans l'administration. Comme pour les reservations de creneaux, le personnel delegue n'agit que sur les comptes
 * qu'il gere (`User::canManage`) : jamais sur ceux des administrateurs ou du personnel.
 */
class LoanController extends Controller
{
    public function __construct(private Lending $lending) {}

    /** Comptes actifs pour le nouveau pret (JSON, meme recherche que le planning). */
    public function users(Request $request): JsonResponse
    {
        $term = mb_substr(trim(RequestText::get($request, 'q')), 0, 100);
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }
        $staff = $request->user();
        $like = "%{$term}%";
        $users = User::where('is_active', true)
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('classe', 'like', $like))
            ->orderBy('name')->limit(25)->get()->filter(fn (User $user) => $staff->canManage($user))->take(10);

        return response()->json($users->map(function (User $user) {
            $overdue = $this->lending->hasOverdue($user);

            return ['id' => $user->id, 'label' => $user->name . ($user->classe ? " ({$user->classe})" : ''), 'warn' => $overdue,
                'detail' => $overdue ? 'Livre en retard' : $user->email];
        })->values());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'book_id' => ['required', 'integer', 'exists:plugin_livres_books,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'copy_code' => ['nullable', 'string', 'max:50'],
        ], ['book_id.required' => 'Choisissez un livre.', 'user_id.required' => 'Choisissez une personne.']);
        $user = User::findOrFail($data['user_id']);
        abort_unless($request->user()->canManage($user), 403);
        $book = Book::findOrFail($data['book_id']);

        return $this->attempt(function () use ($user, $book, $data) {
            $warning = $this->warning($user);
            $loan = $this->lending->lend($user, $book, $data['copy_code'] ?? null);
            ActivityLogger::log('Prêt de livre enregistré', "{$book->label()} - {$user->name}");

            return [$this->lent($loan), $warning];
        });
    }

    public function handOver(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorizeLoan($request, $loan);
        $copyCode = mb_substr(RequestText::get($request, 'copy_code'), 0, 50);

        return $this->attempt(function () use ($loan, $copyCode) {
            $this->lending->handOver($loan, $copyCode);
            $this->log('Livre remis', $loan);

            return [$this->lent($loan->refresh()), null];
        });
    }

    public function giveBack(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorizeLoan($request, $loan);

        return $this->attempt(function () use ($loan) {
            $this->lending->giveBack($loan);
            $this->log('Livre rendu', $loan);

            return ['Retour enregistré.', null];
        });
    }

    public function extend(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorizeLoan($request, $loan);

        return $this->attempt(function () use ($loan) {
            $this->lending->extend($loan);
            $this->log('Prêt de livre prolongé', $loan);

            return ['Prêt prolongé jusqu\'au ' . $loan->due_on->isoFormat('dddd D MMMM') . '.', null];
        });
    }

    public function cancel(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorizeLoan($request, $loan);

        return $this->attempt(function () use ($loan) {
            $this->lending->cancel($loan);
            $this->log('Réservation de livre annulée', $loan);

            return ['Réservation annulée.', null];
        });
    }

    /**
     * Lance l'operation ; un refus devient un message d'erreur.
     *
     * @param  \Closure(): array{0: string, 1: ?string}  $operation  message de reussite et avertissement eventuel
     */
    private function attempt(\Closure $operation): RedirectResponse
    {
        try {
            [$success, $warning] = $operation();
        } catch (LendingRefused $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $success)->with('warning', $warning);
    }

    /** Le personnel prete sans limite ni blocage, mais il le sait. */
    private function warning(User $user): ?string
    {
        return match (true) {
            $this->lending->hasOverdue($user) => "{$user->name} a un livre en retard.",
            $this->lending->activeCount($user) >= $this->lending->limitFor($user) => "{$user->name} dépasse sa limite de livres.",
            default => null,
        };
    }

    private function lent(Loan $loan): string
    {
        return 'Prêt enregistré' . ($loan->copy ? " (exemplaire {$loan->copy->code})" : '')
            . ' : à rendre le ' . $loan->due_on->isoFormat('dddd D MMMM') . '.';
    }

    private function authorizeLoan(Request $request, Loan $loan): void
    {
        // Compte supprime : le livre reste a rendre, tout le personnel du catalogue peut le traiter
        abort_unless($loan->user === null || $request->user()->canManage($loan->user), 403);
    }

    private function log(string $action, Loan $loan): void
    {
        ActivityLogger::log($action, $loan->book->label() . ' - ' . ($loan->user?->name ?? 'compte supprimé'));
    }
}
