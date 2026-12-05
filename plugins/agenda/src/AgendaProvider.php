<?php

namespace NovaPlugin\Agenda;

use App\Events\UserDeleted;
use App\Plugins\PluginProvider;
use NovaPlugin\Agenda\Models\Feed;

class AgendaProvider extends PluginProvider
{
    public const ID = 'agenda';

    public function boot(): void
    {
        $this->loadViews();
        $this->userRoutes('routes/user.php');
        $this->publicRoutes('routes/public.php');

        $this->listen(UserDeleted::class, fn (UserDeleted $event) => Feed::whereKey($event->user->id)->delete());

        // Astuce « Le saviez-vous ? » (API 6) : seulement sur un site qui la connait, l'extension reste en API 3
        if (method_exists($this, 'tip')) {
            $this->tip('abonnement', 'Vos réservations peuvent s\'ajouter toutes seules à l\'agenda de votre téléphone : voir [Mon agenda].',
                route: 'plugin.agenda.index', when: fn ($user) => ! Feed::whereKey($user->id)->exists());
        }
    }
}
