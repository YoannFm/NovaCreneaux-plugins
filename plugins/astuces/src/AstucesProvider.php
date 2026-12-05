<?php

namespace NovaPlugin\Astuces;

use App\Events\UserDeleted;
use App\Models\User;
use App\Plugins\Manifest;
use App\Plugins\PluginProvider;
use App\Plugins\PluginTips;
use App\Support\Permission;

class AstucesProvider extends PluginProvider
{
    public function boot(): void
    {
        $this->loadViews();
        $this->adminRoutes('routes/admin.php', 'gerer');
        $this->userRoutes('routes/user.php');
        $this->app->singleton(TipBook::class);
        $this->siteTips();

        $book = fn () => $this->app->make(TipBook::class);
        $this->homeWidget('Le saviez-vous ?', 'astuces::widget', fn (User $user) => $this->widget($user, PluginTips::HOME, 'accueil'), 'bi-lightbulb');
        $this->dashboardWidget('Le saviez-vous ?', 'astuces::widget', null,
            fn (User $user) => $this->widget($user, PluginTips::ADMIN, 'tableau_de_bord'), 'bi-lightbulb');
        $this->profileWidget('Astuces', 'astuces::profile',
            fn (User $user) => ['choice' => $book()->choiceInProfile(), 'shown' => ! $book()->hiddenFor($user)], 'bi-lightbulb');

        $this->listen(UserDeleted::class, fn (UserDeleted $event) => $book()->forget($event->user->id));
    }

    /** Variables du bloc « Le saviez-vous ? » d'un endroit ; $setting coupe l'endroit (aucune astuce, donc aucune carte). */
    private function widget(User $user, string $place, string $setting): array
    {
        return [
            'tips' => $this->setting($setting) ? $this->app->make(TipBook::class)->shownFor($user, $place, $this->setting('ordre') === 'hasard') : [],
            'delay' => $this->setting('defilement'),
        ];
    }

    /** Astuces sur le site lui-meme ; chaque extension declare les siennes. Une astuce deja suivie disparait. */
    private function siteTips(): void
    {
        $this->tip('double_authentification', 'Protégez votre compte : activez la [double authentification] dans Mon profil.',
            route: 'profile.edit', when: fn (User $user) => ! $user->hasAnyMfa());
        $this->tip('emails', 'Vous choisissez les e-mails que vous recevez dans [Mon profil].', route: 'profile.edit');
        $this->tip('annuler', 'Un empêchement ? Annulez votre réservation dans [Mes réservations] : la place revient à quelqu\'un d\'autre.',
            route: 'reservations.my', when: fn (User $user) => $user->upcomingReservations()->isNotEmpty());
        $this->tip('mode_sombre', 'Le bouton en forme de lune, en haut de la page, passe le site en mode sombre.');

        $this->tip('planning_pdf', 'Le planning d\'un jour s\'exporte en PDF, avec au choix une feuille d\'appel par créneau, dans [Réservations].',
            PluginTips::ADMIN, 'admin.reservations.index', Permission::RESERVATIONS);
        $this->tip('import_csv', 'Une classe entière s\'ajoute d\'un coup avec un fichier CSV, dans [Utilisateurs].',
            PluginTips::ADMIN, 'admin.users.index', Permission::USERS);
        $this->tip('modeles', 'Les e-mails, les PDF et les pages du site se personnalisent dans [Paramètres > E-mails, PDF et pages].',
            PluginTips::ADMIN, 'admin.documents.index', Manifest::ADMIN_ONLY);
        $this->tip('sauvegarde', 'Avant un gros changement, une [sauvegarde de la base] se fait en un clic.',
            PluginTips::ADMIN, 'admin.update.index', Manifest::ADMIN_ONLY);
        $this->tip('extensions', 'Des [extensions] ajoutent des fonctions : liste d\'attente, rappels, statistiques, agenda...',
            PluginTips::ADMIN, 'admin.plugins.index', Manifest::ADMIN_ONLY);
    }
}
