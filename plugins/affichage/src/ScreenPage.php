<?php

namespace NovaPlugin\Affichage;

use App\Documents\DocumentStyle;
use App\Documents\MailFrame as F;
use App\Plugins\PluginSettings;
use Carbon\CarbonImmutable;

/**
 * L'ecran comme page personnalisable (Parametres > E-mails, PDF et pages, document `affichage.ecran`) : heure, places
 * libres du jour et texte defilant sont des blocs ; titre, textes, images et fond se reglent comme sur une page du site.
 */
final class ScreenPage
{
    /** Arguments de PluginProvider::page(), donnes par le fournisseur : `$this->page(...ScreenPage::definition())`. */
    public static function definition(): array
    {
        return [
            'name' => 'ecran',
            'label' => 'Écran d\'affichage',
            'description' => 'Page plein écran de l\'entrée : heure, places libres de chaque créneau du jour, texte défilant.',
            'view' => 'affichage::screen',
            'widgets' => [
                'clock' => ['label' => 'Heure et date', 'icon' => 'bi-clock', 'view' => 'affichage::widgets.clock',
                    'fields' => ['date' => ['Afficher la date', 'toggle']], 'defaults' => ['date' => true, 'align' => 'right']],
                'board' => ['label' => 'Places libres du jour', 'icon' => 'bi-grid-3x3-gap', 'view' => 'affichage::widgets.board',
                    'fields' => ['past' => ['Montrer les créneaux terminés', 'toggle'], 'closed' => ['Montrer les ressources fermées aujourd\'hui', 'toggle']],
                    'defaults' => ['past' => true, 'closed' => true]],
                'ticker' => ['label' => 'Texte défilant', 'icon' => 'bi-chat-left-text', 'view' => 'affichage::widgets.ticker',
                    'fields' => ['text' => ['Texte (variables permises)', 'text'], 'speed' => ['Durée d\'un passage (secondes)', 'number', ['min' => 5, 'max' => 120]]],
                    'defaults' => ['text' => 'Bienvenue au {{ site }} !', 'speed' => 20]],
            ],
            'defaultDesign' => fn () => [
                'style' => ['padding' => 32] + DocumentStyle::PAGE_DEFAULTS,
                'blocks' => [
                    F::block('heading', ['html' => '{{ site }}', 'font_size' => 40, 'line_height' => 120, 'span' => '6', 'padding_top' => 28, 'margin_bottom' => 16]),
                    F::block('widget', ['widget' => 'clock', 'span' => '6', 'align' => 'right', 'padding_top' => 24, 'margin_bottom' => 16]),
                    F::block('widget', ['widget' => 'board', 'margin_bottom' => 32]),
                ],
            ],
            'preview' => fn () => self::viewData(0),
        ];
    }

    /** Variables de la vue de l'ecran ; $refresh : secondes avant de recharger la page (0 : jamais, dans l'editeur). */
    public static function viewData(int $refresh): array
    {
        $now = CarbonImmutable::now();

        return [
            'now' => $now,
            'rows' => app(TodayBoard::class)->rows($now),
            'dark' => app(PluginSettings::class)->get(AffichageProvider::ID, 'theme') === 'sombre',
            'refresh' => $refresh,
        ];
    }
}
