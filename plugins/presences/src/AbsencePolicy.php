<?php

namespace NovaPlugin\Presences;

use App\Models\Sanction;
use App\Models\User;
use App\Plugins\PluginSettings;
use App\Services\ActivityLogger;
use App\Services\SiteNotifier;
use NovaPlugin\Presences\Models\Mark;

/**
 * Sanction automatique apres plusieurs absences non justifiees, si le reglage la demande (par defaut : rien, les
 * absences sont seulement notees). Memes regles que la fiche d'un compte :
 * seulement un compte que la personne qui fait l'appel gere, jamais une seconde suspension en cours. Les absences
 * comptees ne comptent plus pour la sanction suivante. La personne est prevenue par la cloche du site.
 */
class AbsencePolicy
{
    public function __construct(private PluginSettings $settings, private SiteNotifier $notifier) {}

    /** @return ?string message pour la personne qui fait l'appel, ou null sans sanction */
    public function apply(User $student, User $staff): ?string
    {
        $threshold = $this->setting('seuil');
        // Seuil 0 : reglage de la version 1.0 qui voulait dire « jamais »
        if ($this->setting('sanction') === 'aucune' || $threshold < 1
            || ! $staff->canManage($student) || $student->hasAdminAccess() || $student->is($staff)) {
            return null;
        }
        $absences = Mark::unsanctionedAbsences($student->id, today()->subDays($this->setting('periode_jours') - 1)->toDateString());
        $count = (clone $absences)->count();
        $isBan = $this->setting('sanction') === 'ban';
        if ($count < $threshold || ($isBan && $student->activeBan())) {
            return null;
        }

        $reason = "{$count} absences non justifiées en {$this->setting('periode_jours')} jours (appel des présences).";
        $until = $isBan ? today()->addDays($this->setting('duree_jours')) : null;
        Sanction::create([
            'user_id' => $student->id, 'admin_id' => $staff->id, 'type' => $isBan ? 'ban' : 'warning',
            'severity' => $isBan ? 'minor' : null, 'reason' => $reason, 'banned_until' => $until,
        ]);
        $absences->update(['sanctioned_at' => now()]);

        $what = $isBan ? "suspendu jusqu'au {$until->format('d/m/Y')}" : 'averti';
        ActivityLogger::log($isBan ? 'Utilisateur suspendu' : 'Avertissement donné', "{$student->name}, automatiquement : {$reason}");
        $this->notifier->send($student, $isBan ? 'Réservations suspendues' : 'Avertissement', $isBan
            ? "{$reason} Vous ne pouvez plus réserver jusqu'au {$until->format('d/m/Y')} inclus."
            : "{$reason} Pensez à annuler une réservation quand vous ne venez pas.", 'warning');

        return "{$student->name} a été {$what} ({$count} absences).";
    }

    private function setting(string $key): mixed
    {
        return $this->settings->get(PresencesProvider::ID, $key);
    }
}
