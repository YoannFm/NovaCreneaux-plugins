<?php

namespace NovaPlugin\Astuces;

use App\Models\User;
use App\Plugins\PluginTips;
use Illuminate\Support\Facades\DB;
use NovaPlugin\Astuces\Models\CustomTip;

/**
 * Astuces a montrer : celles declarees par le site et les extensions (PluginTips, deja filtrees par permission et
 * condition, sauf celles a montrer toujours) moins celles coupees par l'administration, avec le texte et le lien
 * qu'elle a pu changer, plus celles qu'elle a ecrites. Rien pour un compte qui les a masquees dans Mon profil.
 */
class TipBook
{
    private const DISABLED = 'plugin_astuces_disabled';
    private const HIDDEN = 'plugin_astuces_hidden';
    /** Texte, lien et affichage choisis ici pour une astuce declaree (table creee pour le texte en 1.1.0) */
    private const OVERRIDES = 'plugin_astuces_texts';

    public function __construct(private PluginTips $tips) {}

    /** @return list<string> HTML echappe de chaque astuce : melange, ou celles declarees puis celles ecrites ici ($shuffle faux) */
    public function shownFor(User $user, string $place, bool $shuffle = true): array
    {
        if ($this->hiddenFor($user) || ($place === PluginTips::ADMIN && ! $user->hasAdminAccess())) {
            return [];
        }
        $disabled = $this->disabledIds();
        $overrides = $this->overrides();
        $texts = array_column($this->tips->all(), 'text', 'id');
        $always = array_keys(array_filter($overrides, fn (array $override) => $override['always']));
        $declared = [];
        foreach ($this->tips->for($user, $place, $always) as $tip) {
            if (in_array($tip['id'], $disabled, true)) {
                continue;
            }
            $override = $overrides[$tip['id']] ?? null;
            $declared[] = $override === null || ($override['text'] === null && $override['url'] === null) ? $tip['html']
                : TipText::html($override['text'] ?? $texts[$tip['id']], $override['url'] ?? self::linkOf($tip['html']));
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

    /**
     * @return array<string, array{text: ?string, url: ?string, always: bool}> astuce declaree => texte et lien choisis
     *         ici (null : ceux d'origine), et montree meme quand sa condition est fausse
     */
    public function overrides(): array
    {
        return DB::table(self::OVERRIDES)->get()
            ->mapWithKeys(fn ($row) => [$row->tip_id => ['text' => $row->text, 'url' => $row->url, 'always' => (bool) $row->always]])->all();
    }

    /** Texte ou lien vide : celui d'origine. Rien de change : l'astuce redevient celle d'origine. */
    public function setOverride(string $tipId, ?string $text, ?string $url, bool $always = false): void
    {
        $text = self::filled($text);
        $url = self::filled($url);
        $text === null && $url === null && ! $always
            ? DB::table(self::OVERRIDES)->where('tip_id', $tipId)->delete()
            : DB::table(self::OVERRIDES)->updateOrInsert(['tip_id' => $tipId], ['text' => $text, 'url' => $url, 'always' => $always]);
    }

    private static function filled(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : trim($value);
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
