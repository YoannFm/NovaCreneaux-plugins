<?php

namespace NovaPlugin\Statistiques;

use App\Events\ReservationCancelled;
use App\Plugins\PluginProvider;
use NovaPlugin\Statistiques\Models\Cancellation;

class StatistiquesProvider extends PluginProvider
{
    /** Identifiant de plugin.json, pour lire les reglages hors du fournisseur. */
    public const ID = 'statistiques';

    public function boot(): void
    {
        $this->loadViews();
        $this->adminRoutes('routes/admin.php', 'voir');

        $this->listen(ReservationCancelled::class, fn (ReservationCancelled $event) => Cancellation::record($event));

        $this->dashboardWidget('Fréquentation de la semaine', 'statistiques::widget', 'voir',
            fn () => ['summary' => WeekSummary::current()], 'bi-graph-up');

        // Chaque heure : l'heure d'envoi est un reglage, lu au moment de la tache (jamais au demarrage du site)
        $this->hourly('bilan', fn () => app(ScheduledReport::class)->sendDue());

        $this->daily('purge-annulations', fn () => Cancellation::purgeOlderThan($this->setting('conservation_jours')), '04:10');
    }
}
