<?php

namespace NovaPlugin\Astuces;

use App\Events\UserDeleted;
use App\Models\User;
use App\Plugins\Manifest;
use App\Plugins\PluginProvider;
use App\Plugins\PluginTips;
use App\Plugins\TipVotes;
use App\Support\Permission;
use NovaPlugin\Astuces\Models\CustomTip;

class AstucesProvider extends PluginProvider
{
    public function boot(): void
    {
        $this->loadViews();
        $this->adminRoutes('routes/admin.php', 'gerer');
        $this->userRoutes('routes/user.php');
        $this->app->singleton(TipBook::class);
        $this->siteTips();
        // Les astuces ecrites dans l'administration se votent comme les autres : on autorise leurs cles aupres du socle
        $this->authorizeTipVotes(fn (User $user, string $key) => $this->customTipVisible($user, $key));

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
        $book = $this->app->make(TipBook::class);
        $shown = $this->setting($setting) ? $book->shownFor($user, $place, $this->setting('ordre') === 'hasard') : [];

        return [
            'tips' => $this->withVotes($user, $shown),
            'delay' => $this->setting('defilement'),
            // Presentation choisie dans les reglages (simple, grand, accent) ; la vue retombe sur « grand » si vide
            'apparence' => $this->setting('apparence'),
            // Rappel du choix de Mon profil, affiche sous les astuces quand l'administration le laisse a chacun
            'profileHint' => $book->choiceInProfile(),
        ];
    }

    /**
     * Ajoute a chaque astuce les totaux de votes et le vote du compte, quand les boutons sont actifs. Toutes les
     * astuces affichees portent une cle (astuces integrees et astuces maison), donc toutes se votent.
     *
     * @param  list<array{html: string, key: ?string}>  $shown
     * @return list<array{html: string, key: ?string, up: int, down: int, mine: int}>
     */
    private function withVotes(User $user, array $shown): array
    {
        $voting = (bool) $this->setting('votes');
        $keys = $voting ? array_values(array_filter(array_column($shown, 'key'))) : [];
        $votes = $this->app->make(TipVotes::class);
        $counts = $votes->counts($keys);
        $mine = $votes->userVotes($user, $keys);

        return array_map(fn (array $tip) => [
            'html' => $tip['html'],
            'key' => $voting ? $tip['key'] : null,
            'up' => $tip['key'] !== null ? ($counts[$tip['key']]['up'] ?? 0) : 0,
            'down' => $tip['key'] !== null ? ($counts[$tip['key']]['down'] ?? 0) : 0,
            'mine' => $tip['key'] !== null ? ($mine[$tip['key']] ?? 0) : 0,
        ], $shown);
    }

    /**
     * Le compte peut-il voter sur une astuce maison ? Elle doit exister, etre affichee, et de l'endroit que le compte
     * voit (tableau de bord : personnel seulement). Rend null si la cle n'est pas une astuce maison (le socle refuse).
     */
    private function customTipVisible(User $user, string $key): ?bool
    {
        if (! str_starts_with($key, CustomTip::ID_PREFIX)) {
            return null;
        }
        $tip = CustomTip::where('id', (int) substr($key, strlen(CustomTip::ID_PREFIX)))->where('is_active', true)->first();

        return $tip !== null && ($tip->place !== PluginTips::ADMIN || $user->hasAdminAccess());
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
