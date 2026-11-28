<?php

namespace NovaPlugin\Statistiques;

use App\Models\User;
use App\Plugins\PluginSettings;
use App\Services\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Bilan de la semaine passee (lundi a dimanche), envoye une fois par semaine a partir du lundi a l'heure choisie,
 * aux comptes actifs qui ont la permission et ne l'ont pas refuse. Un lundi manque (serveur arrete) est rattrape.
 */
class WeeklyReport
{
    public const PERMISSION = 'statistiques.bilan';
    public const MAIL = 'statistiques.bilan';
    private const TABLE = 'plugin_statistiques_reports';

    public function __construct(private PluginSettings $settings) {}

    /** @return ?int nombre de destinataires, ou null si rien n'etait du */
    public function sendDue(): ?int
    {
        $now = CarbonImmutable::now();
        $thisMonday = $now->startOfWeek();
        $week = Period::between($thisMonday->subWeek(), $thisMonday->subDay());
        $due = $now->greaterThanOrEqualTo($thisMonday->setTime($this->settings->get(StatistiquesProvider::ID, 'bilan_heure'), 0));
        if (! $due || DB::table(self::TABLE)->where('week_start', $week->from->toDateString())->exists()) {
            return null;
        }

        $report = StatisticsReport::for($week, null, $this->settings->get(StatistiquesProvider::ID, 'afficher_classes'));
        $previousTotal = ReservationRows::in($week->shift(-7))->count();
        $sent = 0;
        foreach ($this->recipients() as $user) {
            try {
                Mail::to($user->email)->send(new WeeklyReportMail($report, $previousTotal));
                $sent++;
            } catch (\Throwable $e) {
                report($e);
            }
        }
        DB::table(self::TABLE)->insert(['week_start' => $week->from->toDateString(), 'recipients' => $sent, 'sent_at' => now()]);
        ActivityLogger::log('Bilan hebdomadaire envoyé', "Semaine {$week->label()} : {$sent} destinataire(s)");

        return $sent;
    }

    /** @return Collection<int, User> */
    private function recipients(): Collection
    {
        return User::with('role')->where('is_active', true)->get()
            ->filter(fn (User $user) => $user->hasPermission(self::PERMISSION) && $user->wantsMail(self::MAIL));
    }
}
