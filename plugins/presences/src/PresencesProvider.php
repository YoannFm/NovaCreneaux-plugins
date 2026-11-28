<?php

namespace NovaPlugin\Presences;

use App\Events\ReservationCancelled;
use App\Events\UserDeleted;
use App\Plugins\PluginProvider;
use NovaPlugin\Presences\Models\Mark;

class PresencesProvider extends PluginProvider
{
    public const ID = 'presences';

    public function boot(): void
    {
        $this->loadViews();
        $this->adminRoutes('routes/appel.php', 'appel');
        foreach (AttendancePdf::documents() as $document) {
            $this->document(...$document);
        }

        // Rien ne reste d'un compte supprime, ni d'une reservation annulee
        $this->listen(UserDeleted::class, fn (UserDeleted $event) => Mark::where('user_id', $event->user->id)->delete());
        $this->listen(ReservationCancelled::class, fn (ReservationCancelled $event) => Mark::where('reservation_id', $event->reservation->id)->delete());
    }
}
