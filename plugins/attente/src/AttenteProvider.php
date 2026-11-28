<?php

namespace NovaPlugin\Attente;

use App\Events\ReservationCancelled;
use App\Events\ReservationCreated;
use App\Events\UserDeleted;
use App\Plugins\PluginProvider;
use NovaPlugin\Attente\Models\Entry;

class AttenteProvider extends PluginProvider
{
    public function boot(): void
    {
        $this->loadViews();
        $this->document(...PlaceFreedMail::document());
        $this->userRoutes('routes/user.php');

        $this->listen(ReservationCancelled::class, fn (ReservationCancelled $event) => app(WaitingList::class)->fillFreedPlace($event));
        // Une personne qui reserve le creneau (elle-meme ou par la liste) n'attend plus
        $this->listen(ReservationCreated::class, fn (ReservationCreated $event) => Entry::where('user_id', $event->reservation->user_id)
            ->where('slot_id', $event->reservation->slot_id)->whereDate('reservation_date', $event->reservation->reservation_date->toDateString())->delete());
        $this->listen(UserDeleted::class, fn (UserDeleted $event) => Entry::where('user_id', $event->user->id)->delete());

        $this->daily('purge', fn () => Entry::whereDate('reservation_date', '<', today()->toDateString())->delete(), '03:40');
    }
}
