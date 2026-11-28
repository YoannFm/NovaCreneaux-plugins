<?php

namespace NovaPlugin\Statistiques;

use App\Plugins\PluginSettings;
use App\Services\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Bilan par e-mail, au rythme choisi (ReportSchedule), envoye une fois par envoi prevu aux destinataires
 * (ReportRecipients), ou a la demande de l'administrateur. Un envoi manque (serveur arrete) est rattrape pendant deux jours : au-dela, le
 * bilan serait trop ancien (et l'activation de l'extension enverrait aussitot celui de la semaine passee).
 */
class ScheduledReport
{
    private const TABLE = 'plugin_statistiques_reports';
    private const CATCH_UP_DAYS = 2;

    public function __construct(private PluginSettings $settings) {}

    /** Envoi programme, s'il est du. @return ?int nombre d'adresses, ou null si rien n'etait du */
    public function sendDue(): ?int
    {
        if (! $this->settings->get(StatistiquesProvider::ID, 'bilan_actif')) {
            return null;
        }
        $now = CarbonImmutable::now();
        $schedule = ReportSchedule::fromSettings($this->settings);
        $occurrence = $schedule->lastOccurrence($now);
        if ($occurrence->lessThan($now->subDays(self::CATCH_UP_DAYS))
            || DB::table(self::TABLE)->where('scheduled_for', $occurrence->toDateString())->exists()) {
            return null;
        }

        $sent = $this->send($schedule->period($occurrence), 'Bilan des statistiques envoyé');
        DB::table(self::TABLE)->insert(['scheduled_for' => $occurrence->toDateString(), 'recipients' => $sent, 'sent_at' => now()]);

        return $sent;
    }

    /** Envoi demande par l'administrateur : les $days derniers jours, aujourd'hui compris, sans toucher au calendrier. */
    public function sendNow(int $days): int
    {
        return $this->send(Period::lastDays($days), 'Bilan des statistiques envoyé (à la demande)');
    }

    /** @return int nombre d'adresses qui l'ont recu */
    private function send(Period $period, string $logAction): int
    {
        $report = StatisticsReport::for($period, null, $this->settings->get(StatistiquesProvider::ID, 'afficher_classes'));
        $previousTotal = ReservationRows::in($period->shift(-$period->days()))->count();
        $sent = 0;
        foreach (ReportRecipients::addresses() as $recipient) {
            try {
                Mail::to($recipient['email'])->send(new ReportMail($report, $previousTotal, $recipient['account']));
                $sent++;
            } catch (\Throwable $e) {
                report($e);
            }
        }
        ActivityLogger::log($logAction, ucfirst($period->label()) . " : {$sent} destinataire(s)");

        return $sent;
    }
}
