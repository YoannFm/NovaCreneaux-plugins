<?php

namespace NovaPlugin\Livres;

use App\Events\UserDeleted;
use App\Models\User;
use App\Plugins\Manifest;
use App\Plugins\PluginProvider;
use App\Plugins\PluginTips;
use NovaPlugin\Livres\Mails\DueSoonMail;
use NovaPlugin\Livres\Mails\OverdueMail;
use NovaPlugin\Livres\Mails\ReservationMail;
use NovaPlugin\Livres\Models\Catalog;
use NovaPlugin\Livres\Models\Loan;

class LivresProvider extends PluginProvider
{
    public function boot(): void
    {
        $this->loadViews();
        $this->app->singleton(BookCovers::class, fn () => new BookCovers(storage_path('app/plugin-livres-covers')));
        $this->document(...ReservationMail::document());
        $this->document(...DueSoonMail::document());
        $this->document(...OverdueMail::document());

        $this->adminRoutes('routes/admin.php', 'gerer');
        // Limites par role : l'administrateur seul (un role delegue pourrait relever la sienne)
        $this->adminRoutes('routes/limits.php', Manifest::ADMIN_ONLY);
        $this->userRoutes('routes/user.php');

        $this->homeWidget('Mes livres', 'livres::home', fn (User $user) => [
            'loans' => Loan::with('book')->where('user_id', $user->id)->active()->orderBy('id')->get(),
        ], 'bi-book');
        $this->dashboardWidget('Livres', 'livres::dashboard', 'gerer', fn () => [
            'toHandOver' => Loan::where('status', Loan::RESERVED)->count(),
            'overdue' => Loan::overdue()->count(),
            'borrowed' => Loan::where('status', Loan::BORROWED)->count(),
        ], 'bi-book');

        $this->tip('catalogue', 'Vous pouvez emprunter des livres : cherchez-les dans [Livres].', route: 'plugin.livres.index',
            when: fn () => Catalog::where('is_active', true)->exists());
        $this->tip('isbn', 'Un livre se remplit tout seul à partir de son ISBN : titre, auteur, éditeur. Voir [Livres].', PluginTips::ADMIN,
            route: 'admin.plugin.livres.index', permission: 'gerer');

        // Le compte part avec ses reservations et son historique ; un livre encore en main reste a rendre
        $this->listen(UserDeleted::class, function (UserDeleted $event): void {
            Loan::where('user_id', $event->user->id)->where('status', Loan::BORROWED)->update(['user_id' => null]);
            Loan::where('user_id', $event->user->id)->delete();
        });

        $this->hourly('suivi', fn () => app(LoanFollowUp::class)->run());
        $this->hourly('couvertures', fn () => app(BookCovers::class)->fetchMissing());
        $this->daily('purge', fn () => app(LoanFollowUp::class)->purge(), '03:50');
    }
}
