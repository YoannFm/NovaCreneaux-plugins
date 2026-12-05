<?php

namespace NovaPlugin\Astuces;

use App\Plugins\PluginTips;

/**
 * Texte d'une astuce ecrite ou changee ici. En plus de l'ecriture du site (PluginTips::html : `[texte]` devient le lien
 * de l'astuce, sinon « En savoir plus »), `[texte](adresse)` fait un lien vers cette adresse, autant de fois que voulu.
 * Une adresse est une adresse web (http, https), un chemin du site (/...) ou commence par $BASEURL (adresse du site) :
 * jamais javascript: ni //autre-site. Une adresse refusee est verifiee a l'enregistrement (rule) ; au rendu, elle
 * laisse le texte tel quel.
 */
class TipText
{
    public const BASE_URL = '$BASEURL';
    private const INLINE_LINK = '/\[([^\]]+)\]\(([^)\s]+)\)/';
    private const SAFE_URL = '#^(https?://\S+|/(?!/)\S*|\$BASEURL(/\S*)?)$#';
    /** Marque d'un lien deja traite, que l'echappement laisse intact (caractere d'usage prive) */
    private const MARK = "\u{E000}";

    /** Regle de validation d'un lien seul (champ Lien) */
    public static function urlRules(): array
    {
        return ['nullable', 'string', 'max:255', 'regex:' . self::SAFE_URL];
    }

    /** Regle de validation d'un texte : chaque `[texte](adresse)` doit avoir une adresse acceptee */
    public static function textRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (is_string($value) && ($bad = self::invalidUrls($value)) !== []) {
                $fail('Lien refusé : « ' . $bad[0] . ' ». Une adresse web (https://...), une page du site (/...) ou $BASEURL/...');
            }
        };
    }

    /** @return list<string> adresses refusees dans les `[texte](adresse)` du texte */
    public static function invalidUrls(string $text): array
    {
        preg_match_all(self::INLINE_LINK, $text, $matches);

        return array_values(array_filter($matches[2], fn (string $url) => ! preg_match(self::SAFE_URL, $url)));
    }

    /** HTML echappe de l'astuce : `[texte](adresse)` d'abord, puis l'ecriture du site avec le lien $url */
    public static function html(string $text, ?string $url): string
    {
        $links = [];
        $text = preg_replace_callback(self::INLINE_LINK, function (array $m) use (&$links) {
            if (! preg_match(self::SAFE_URL, $m[2])) {
                return $m[1];
            }
            $links[] = '<a href="' . e(self::resolve($m[2])) . '">' . e($m[1]) . '</a>';

            return self::MARK . (count($links) - 1) . self::MARK;
        }, $text);
        // Des liens deja ecrits dans le texte et aucun `[texte]` : pas de « En savoir plus » en plus
        $url = $links !== [] && ! preg_match('/\[[^\]]+\]/', $text) ? null : $url;
        $html = PluginTips::html($text, $url === null ? null : self::resolve($url));

        return preg_replace_callback('/' . self::MARK . '(\d+)' . self::MARK . '/u', fn (array $m) => $links[(int) $m[1]], $html);
    }

    /** $BASEURL devient l'adresse du site (sans / final) */
    public static function resolve(string $url): string
    {
        return str_starts_with($url, self::BASE_URL) ? rtrim(url('/'), '/') . substr($url, strlen(self::BASE_URL)) : $url;
    }
}
