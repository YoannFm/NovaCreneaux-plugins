<?php

namespace NovaPlugin\Rappels;

use App\Models\Reservation;
use App\Plugins\PluginSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Envoie les rappels dus : a partir de l'heure choisie, pour les seances du lendemain (ou du jour meme) pas encore
 * commencees. Une reservation n'a qu'un rappel ; un envoi qui echoue est retente a la tache suivante.
 */
class ReminderSender
{
    public const ID = 'rappels';
    public const MAIL = 'rappels.rappel';
    private const TABLE = 'plugin_rappels_sent';
    /** Les traces plus vieilles ne servent plus : leur seance est passee. */
    private const KEEP_DAYS = 7;

    public function __construct(private PluginSettings $settings) {}

    /** @return int nombre de rappels envoyes */
    public function sendDue(): int
    {
        DB::table(self::TABLE)->where('sent_at', '<', now()->subDays(self::KEEP_DAYS))->delete();

        $now = CarbonImmutable::now();
        if ($now->hour < $this->settings->get(self::ID, 'heure')) {
            return 0;
        }

        $sent = 0;
        foreach ($this->due($now) as $reservation) {
            if ($this->send($reservation)) {
                $sent++;
            }
        }

        return $sent;
    }

    /** @return Collection<int, Reservation> */
    private function due(CarbonImmutable $now): Collection
    {
        $day = $this->settings->get(self::ID, 'moment') === 'jour' ? $now->startOfDay() : $now->addDay()->startOfDay();

        return Reservation::with('slot.resource', 'user.role')
            ->whereDate('reservation_date', $day->toDateString())
            ->whereNotIn('id', DB::table(self::TABLE)->select('reservation_id'))
            ->get()
            ->filter(fn (Reservation $reservation) => $reservation->user?->is_active
                && $reservation->user->wantsMail(self::MAIL)
                && $reservation->startsAt()->greaterThan($now));
    }

    private function send(Reservation $reservation): bool
    {
        try {
            Mail::to($reservation->user->email)->send(new ReminderMail($reservation));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
        DB::table(self::TABLE)->insert(['reservation_id' => $reservation->id, 'sent_at' => now()]);

        return true;
    }
}
