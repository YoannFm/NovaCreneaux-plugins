<?php

namespace NovaPlugin\Livres;

use App\Plugins\PluginSettings;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use NovaPlugin\Livres\Mails\DueSoonMail;
use NovaPlugin\Livres\Mails\OverdueMail;
use NovaPlugin\Livres\Models\Loan;

/**
 * Tache de chaque heure : reservations pas venues chercher a temps (expirees), rappels avant la date de retour et
 * e-mails de retard (relances selon le reglage). Les e-mails partent dans la journee seulement ; un envoi qui echoue
 * est retente a la tache suivante.
 */
class LoanFollowUp
{
    /** Pas d'e-mail la nuit */
    public const MAIL_HOURS = [8, 20];

    public function __construct(private PluginSettings $settings) {}

    public function run(): void
    {
        Loan::where('status', Loan::RESERVED)->whereDate('pickup_until', '<', today()->toDateString())
            ->update(['status' => Loan::EXPIRED, 'ended_at' => now()]);

        if (now()->hour < self::MAIL_HOURS[0] || now()->hour >= self::MAIL_HOURS[1]) {
            return;
        }
        $this->sendReminders();
        $this->sendOverdueNotices();
    }

    private function sendReminders(): void
    {
        $days = (int) $this->setting('rappel_jours');
        if ($days === 0) {
            return;
        }
        $due = Loan::where('status', Loan::BORROWED)->whereNull('reminded_at')
            ->whereDate('due_on', '>=', today()->toDateString())
            ->whereDate('due_on', '<=', today()->addDays($days)->toDateString());

        $this->send($due, 'reminded_at', fn (Loan $loan) => $loan->user->wantsMail('livres.rappel') ? new DueSoonMail($loan) : null);
    }

    private function sendOverdueNotices(): void
    {
        if (! $this->setting('envoyer_retard')) {
            return;
        }
        $every = (int) $this->setting('relance_jours');
        $due = Loan::overdue()->where(fn (Builder $q) => $q->whereNull('overdue_mailed_at')
            ->when($every > 0, fn (Builder $q) => $q->orWhere('overdue_mailed_at', '<=', now()->subDays($every))));

        $this->send($due, 'overdue_mailed_at', fn (Loan $loan) => new OverdueMail($loan));
    }

    /**
     * Un e-mail par pret, puis la date d'envoi dans `$mark` (aussi quand la personne a refuse cet e-mail : on ne lui
     * repose pas la question a chaque tache).
     *
     * @param  \Closure(Loan): ?Mailable  $mail
     */
    private function send(Builder $loans, string $mark, \Closure $mail): void
    {
        $loans->with('book.resource', 'user')->whereHas('user', fn (Builder $q) => $q->where('is_active', true))
            ->each(function (Loan $loan) use ($mark, $mail) {
                if ($message = $mail($loan)) {
                    try {
                        Mail::to($loan->user->email)->send($message);
                    } catch (\Throwable $e) {
                        report($e);

                        return;
                    }
                }
                $loan->update([$mark => now()]);
            });
    }

    private function setting(string $key): mixed
    {
        return $this->settings->get(Lending::ID, $key);
    }

    /** Tache de chaque jour : l'historique des prets termines depasse `conservation_jours`. */
    public function purge(): void
    {
        Loan::whereNotIn('status', Loan::ACTIVE)
            ->where('ended_at', '<', now()->subDays((int) $this->setting('conservation_jours')))->delete();
    }
}
