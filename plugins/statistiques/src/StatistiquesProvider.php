<?php

namespace NovaPlugin\Statistiques;

use App\Events\ReservationCancelled;
use App\Events\UserDeleted;
use App\Models\User;
use App\Plugins\Manifest;
use App\Plugins\PluginProvider;
use NovaPlugin\Statistiques\Models\Cancellation;
use NovaPlugin\Statistiques\Models\Recipient;

class StatistiquesProvider extends PluginProvider
{
    /** Identifiant de plugin.json, pour lire les reglages hors du fournisseur. */
    public const ID = 'statistiques';

    public function boot(): void
    {
        $this->loadViews();
        $this->document(...ReportMail::document());
        $this->adminRoutes('routes/admin.php', 'voir');
        // Destinataires et envoi immediat : l'administrateur seul decide ou partent les donnees
        $this->adminRoutes('routes/report.php', Manifest::ADMIN_ONLY);

        $this->listen(ReservationCancelled::class, fn (ReservationCancelled $event) => Cancellation::record($event));
        // L'autre adresse choisie pour un compte supprime ne recoit plus rien et n'est pas gardee
        $this->listen(UserDeleted::class, fn (UserDeleted $event) => Recipient::where('user_id', $event->user->id)->delete());

        $this->dashboardWidget('Fréquentation de la semaine', 'statistiques::widget', 'voir',
            fn () => ['summary' => WeekSummary::current()], 'bi-graph-up');

        // Fiche d'un compte dans l'administration (API 7) : tendances et calendrier de ses reservations, calcules sur lui
        $this->userPageWidget('Habitudes de réservation', 'statistiques::user', 'voir',
            fn (User $user) => ['habits' => AccountHabits::for($user)], 'bi-calendar-heart');

        // Chaque heure : l'heure d'envoi est un reglage, lu au moment de la tache (jamais au demarrage du site)
        $this->hourly('bilan', fn () => app(ScheduledReport::class)->sendDue());

        $this->daily('purge-annulations', fn () => Cancellation::purgeOlderThan($this->setting('conservation_jours')), '04:10');
    }
}
