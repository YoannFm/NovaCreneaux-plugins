<?php

namespace NovaPlugin\Affichage;

use App\Plugins\PluginProvider;

class AffichageProvider extends PluginProvider
{
    public const ID = 'affichage';

    public function boot(): void
    {
        $this->loadViews();
        $this->page(...ScreenPage::definition());
        $this->adminRoutes('routes/admin.php', 'gerer');
        $this->publicRoutes('routes/public.php');
    }
}
