<?php

namespace NovaPlugin\Statistiques;

use App\Models\User;
use Illuminate\Support\Collection;
use NovaPlugin\Statistiques\Models\Recipient;

/**
 * Qui recoit le bilan : les comptes actifs qui ont la permission (a leur adresse s'ils ne l'ont pas refuse dans leur
 * profil, a une autre adresse ou pas du tout selon l'administrateur), plus les adresses ajoutees sans compte.
 * Une meme adresse ne recoit qu'un exemplaire.
 */
final class ReportRecipients
{
    public const PERMISSION = 'statistiques.bilan';
    public const MAIL = 'statistiques.bilan';

    /** @return Collection<int, array{user: User, mode: string, email: ?string}> comptes concernes et choix de l'administrateur */
    public static function accounts(): Collection
    {
        $choices = Recipient::whereNotNull('user_id')->get()->keyBy('user_id');

        return User::with('role')->where('is_active', true)->orderBy('name')->get()
            ->filter(fn (User $user) => $user->hasPermission(self::PERMISSION))
            ->map(fn (User $user) => [
                'user' => $user,
                'mode' => $choices[$user->id]->mode ?? Recipient::ACCOUNT,
                'email' => $choices[$user->id]->email ?? null,
            ])
            ->values();
    }

    /** Ce que montre la section « Bilan par e-mail » de la page des statistiques. */
    public static function overview(): array
    {
        $accounts = self::accounts();

        return [
            'accounts' => $accounts,
            'extras' => Recipient::where('mode', Recipient::EXTRA)->orderBy('email')->get(),
            'addresses' => self::addresses($accounts),
        ];
    }

    /**
     * @param  ?Collection  $accounts  resultat de accounts(), s'il est deja calcule
     * @return Collection<int, array{email: string, account: bool}> adresses qui recoivent le bilan
     */
    public static function addresses(?Collection $accounts = null): Collection
    {
        $fromAccounts = ($accounts ?? self::accounts())->map(fn (array $row) => match ($row['mode']) {
            Recipient::SKIP => null,
            // Choix de l'administrateur : une autre boite, que le refus du titulaire (pour la sienne) ne concerne pas
            Recipient::REDIRECT => ['email' => $row['email'], 'account' => false],
            default => $row['user']->wantsMail(self::MAIL) ? ['email' => $row['user']->email, 'account' => true] : null,
        })->filter();
        $extra = Recipient::where('mode', Recipient::EXTRA)->pluck('email')->map(fn (string $email) => ['email' => $email, 'account' => false]);

        return $fromAccounts->concat($extra)->unique(fn (array $row) => mb_strtolower($row['email']))->values();
    }
}
