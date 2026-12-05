<?php

namespace NovaPlugin\Astuces;

use App\Models\User;
use App\Plugins\PluginTips;
use Illuminate\Support\Facades\DB;
use NovaPlugin\Astuces\Models\CustomTip;

/**
 * Astuces a montrer : celles declarees par le site et les extensions (PluginTips, deja filtrees par permission et
 * condition) moins celles coupees par l'administration, avec le texte qu'elle a pu reecrire, plus celles qu'elle a
 * ecrites. Rien pour un compte qui les a masquees dans Mon profil.
 */
class TipBook
{
    private const DISABLED = 'plugin_astuces_disabled';
    private const HIDDEN = 'plugin_astuces_hidden';
    private const TEXTS = 'plugin_astuces_texts';

    public function __construct(private PluginTips $tips) {}

    /** @return list<string> HTML echappe de chaque astuce : melange, ou celles declarees puis celles ecrites ici ($shuffle faux) */
    public function shownFor(User $user, string $place, bool $shuffle = true): array
    {
        if ($this->hiddenFor($user) || ($place === PluginTips::ADMIN && ! $user->hasAdminAccess())) {
            return [];
        }
        $disabled = $this->disabledIds();
        $texts = $this->texts();
        $declared = [];
        foreach ($this->tips->for($user, $place) as $tip) {
            if (! in_array($tip['id'], $disabled, true)) {
                $declared[] = isset($texts[$tip['id']]) ? PluginTips::html($texts[$tip['id']], self::linkOf($tip['html'])) : $tip['html'];
            }
        }
        $custom = CustomTip::where('place', $place)->where('is_active', true)->orderBy('id')->get()->map->html()->all();
        $html = [...$declared, ...$custom];
        if ($shuffle) {
            shuffle($html);
        }

        return $html;
    }

    /**
     * Adresse du lien d'une astuce declaree : PluginTips ne donne que le HTML, qu'il construit toujours en
     * `<a href="adresse echappee">` (PluginTips::html). Un texte reecrit garde ainsi le lien voulu par l'extension.
     */
    private static function linkOf(string $html): ?string
    {
        return preg_match('/<a href="([^"]*)">/', $html, $match) ? html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5) : null;
    }

    /** @return array<string, string> identifiant de l'astuce => texte reecrit par l'administration */
    public function texts(): array
    {
        return DB::table(self::TEXTS)->pluck('text', 'tip_id')->all();
    }

    /** Texte vide ou null : l'astuce reprend son texte d'origine. */
    public function setText(string $tipId, ?string $text): void
    {
        $text === null || trim($text) === ''
            ? DB::table(self::TEXTS)->where('tip_id', $tipId)->delete()
            : DB::table(self::TEXTS)->updateOrInsert(['tip_id' => $tipId], ['text' => trim($text)]);
    }

    /** @return list<string> */
    public function disabledIds(): array
    {
        return DB::table(self::DISABLED)->pluck('tip_id')->all();
    }

    public function setDisabled(string $tipId, bool $disabled): void
    {
        $disabled ? DB::table(self::DISABLED)->insertOrIgnore(['tip_id' => $tipId]) : DB::table(self::DISABLED)->where('tip_id', $tipId)->delete();
    }

    public function hiddenFor(User $user): bool
    {
        return DB::table(self::HIDDEN)->where('user_id', $user->id)->exists();
    }

    public function setHidden(User $user, bool $hidden): void
    {
        $hidden ? DB::table(self::HIDDEN)->insertOrIgnore(['user_id' => $user->id]) : $this->forget($user->id);
    }

    public function forget(int $userId): void
    {
        DB::table(self::HIDDEN)->where('user_id', $userId)->delete();
    }
}
