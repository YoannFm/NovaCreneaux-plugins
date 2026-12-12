<?php

namespace NovaPlugin\Astuces;

use App\Models\User;
use App\Plugins\PluginSettings;
use App\Plugins\PluginTips;
use Illuminate\Support\Facades\DB;
use NovaPlugin\Astuces\Models\CustomTip;

/**
 * Astuces a montrer : celles declarees par le site et les extensions (PluginTips, deja filtrees par permission, et
 * par condition si le reglage `se_cacher` le veut) moins celles coupees par l'administration, avec le texte et le lien
 * qu'elle a pu changer, plus celles qu'elle a ecrites. Rien pour un compte qui les a masquees dans Mon profil, tant que
 * le reglage `profil` laisse ce choix a chacun.
 */
class TipBook
{
    private const DISABLED = 'plugin_astuces_disabled';
    private const HIDDEN = 'plugin_astuces_hidden';
    /** Texte et lien choisis ici pour une astuce declaree (table creee pour le texte en 1.1.0) */
    private const OVERRIDES = 'plugin_astuces_texts';

    public function __construct(private PluginTips $tips, private PluginSettings $settings) {}

    /**
     * Astuces a montrer, chacune avec son HTML echappe et sa cle. La cle (`{id}.{cle}`) est celle d'une astuce declaree,
     * sur laquelle on peut voter ; elle est nulle pour une astuce ecrite ici (pas de cle centrale, donc pas de vote).
     * Melange, ou celles declarees puis celles ecrites ici ($shuffle faux).
     *
     * @return list<array{html: string, key: ?string}>
     */
    public function shownFor(User $user, string $place, bool $shuffle = true): array
    {
        if ($this->hiddenFor($user) || ($place === PluginTips::ADMIN && ! $user->hasAdminAccess())) {
            return [];
        }
        $disabled = $this->disabledIds();
        $overrides = $this->overrides();
        $texts = array_column($this->tips->all(), 'text', 'id');
        // Astuces qui ne se cachent pas : leur condition est ignoree, jamais leur permission
        $always = $this->settings->get('astuces', 'se_cacher') ? [] : array_keys($texts);
        $declared = [];
        foreach ($this->tips->for($user, $place, $always) as $tip) {
            if (in_array($tip['id'], $disabled, true)) {
                continue;
            }
            $override = $overrides[$tip['id']] ?? null;
            $html = $override === null || ($override['text'] === null && $override['url'] === null) ? $tip['html']
                : TipText::html($override['text'] ?? $texts[$tip['id']], $override['url'] ?? self::linkOf($tip['html']));
            $declared[] = ['html' => $html, 'key' => $tip['id']];
        }
        $custom = CustomTip::where('place', $place)->where('is_active', true)->orderBy('id')->get()
            ->map(fn (CustomTip $tip) => ['html' => $tip->html(), 'key' => $tip->tipId()])->all();
        $tips = [...$declared, ...$custom];
        if ($shuffle) {
            shuffle($tips);
        }

        return $tips;
    }

    /**
     * Adresse du lien d'une astuce declaree : PluginTips ne donne que le HTML, qu'il construit toujours en
     * `<a href="adresse echappee">` (PluginTips::html). Un texte reecrit garde ainsi le lien voulu par l'extension.
     */
    private static function linkOf(string $html): ?string
    {
        return preg_match('/<a href="([^"]*)">/', $html, $match) ? html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5) : null;
    }

    /** @return array<string, array{text: ?string, url: ?string}> astuce declaree => texte et lien choisis ici (null : ceux d'origine) */
    public function overrides(): array
    {
        return DB::table(self::OVERRIDES)->get()->mapWithKeys(fn ($row) => [$row->tip_id => ['text' => $row->text, 'url' => $row->url]])->all();
    }

    /** Texte ou lien vide : celui d'origine. Rien de change : l'astuce redevient celle d'origine. */
    public function setOverride(string $tipId, ?string $text, ?string $url): void
    {
        $text = self::filled($text);
        $url = self::filled($url);
        $text === null && $url === null
            ? DB::table(self::OVERRIDES)->where('tip_id', $tipId)->delete()
            : DB::table(self::OVERRIDES)->updateOrInsert(['tip_id' => $tipId], ['text' => $text, 'url' => $url]);
    }

    private static function filled(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : trim($value);
    }

    /** Astuces declarees remises a l'origine : texte, lien et affichage d'origine. @param  list<string>  $tipIds */
    public function restore(array $tipIds): void
    {
        DB::table(self::OVERRIDES)->whereIn('tip_id', $tipIds)->delete();
        DB::table(self::DISABLED)->whereIn('tip_id', $tipIds)->delete();
    }

    /** Toutes les astuces declarees remises a l'origine. */
    public function restoreAll(): void
    {
        DB::table(self::OVERRIDES)->delete();
        DB::table(self::DISABLED)->delete();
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

    /** Chacun peut-il masquer les astuces dans Mon profil (reglage `profil`) ? */
    public function choiceInProfile(): bool
    {
        return (bool) $this->settings->get('astuces', 'profil');
    }

    /** Astuces masquees par le compte ; sans effet tant que le choix n'est plus laisse a chacun (il est garde). */
    public function hiddenFor(User $user): bool
    {
        return $this->choiceInProfile() && DB::table(self::HIDDEN)->where('user_id', $user->id)->exists();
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
