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
 * Bilan par e-mail, au rythme choisi (ReportSchedule), envoye une fois par envoi prevu aux comptes actifs qui ont la
 * permission et ne l'ont pas refuse. Un envoi manque (serveur arrete) est rattrape pendant deux jours : au-dela, le
 * bilan serait trop ancien (et l'activation de l'extension enverrait aussitot celui de la semaine passee).
 */
class ScheduledReport
{
    public const PERMISSION = 'statistiques.bilan';
    public const MAIL = 'statistiques.bilan';
    private const TABLE = 'plugin_statistiques_reports';
    private const CATCH_UP_DAYS = 2;

    public function __construct(private PluginSettings $settings) {}

    /** @return ?int nombre de destinataires, ou null si rien n'etait du */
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

        $period = $schedule->period($occurrence);
        $report = StatisticsReport::for($period, null, $this->settings->get(StatistiquesProvider::ID, 'afficher_classes'));
        $previousTotal = ReservationRows::in($period->shift(-$period->days()))->count();
        $sent = 0;
        foreach ($this->recipients() as $user) {
            try {
                Mail::to($user->email)->send(new ReportMail($report, $previousTotal));
                $sent++;
            } catch (\Throwable $e) {
                report($e);
            }
        }
        DB::table(self::TABLE)->insert(['scheduled_for' => $occurrence->toDateString(), 'recipients' => $sent, 'sent_at' => now()]);
        ActivityLogger::log('Bilan des statistiques envoyé', ucfirst($period->label()) . " : {$sent} destinataire(s)");

        return $sent;
    }

    /** @return Collection<int, User> */
    private function recipients(): Collection
    {
        return User::with('role')->where('is_active', true)->get()
            ->filter(fn (User $user) => $user->hasPermission(self::PERMISSION) && $user->wantsMail(self::MAIL));
    }
}
