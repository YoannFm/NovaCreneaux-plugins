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
    }
}
