<?php

namespace NovaPlugin\Rappels;

use App\Plugins\PluginProvider;

class RappelsProvider extends PluginProvider
{
    public function boot(): void
    {
        $this->document(...ReminderMail::document());

        // Chaque heure : l'heure d'envoi est un reglage, lu au moment de la tache (jamais au demarrage du site)
        $this->hourly('envoi', fn () => app(ReminderSender::class)->sendDue());
    }
}
