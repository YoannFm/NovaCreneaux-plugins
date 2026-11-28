<?php

namespace NovaPlugin\Statistiques;

use App\Documents\DocumentData;
use App\Documents\DocumentType;
use App\Documents\MailFrame as F;
use App\Mail\DocumentMail;
use App\Support\Customization;

/** Bilan des statistiques d'une periode : modele personnalisable dans Admin > Modeles (document `statistiques.bilan`). */
class ReportMail extends DocumentMail
{
    /** @param  bool  $toAccount  envoye a l'adresse d'un compte (qui peut le refuser dans son profil) */
    public function __construct(public StatisticsReport $report, public int $previousTotal, public bool $toAccount = true) {}

    /** Description du document, declaree par le fournisseur : `$this->document(...ReportMail::document())`. */
    public static function document(): array
    {
        $title = fn (string $text) => F::block('text', ['html' => $text, 'font_size' => 15, 'font_weight' => 'bold', 'show_if' => 'avec_reservations',
            'padding_top' => 8, 'margin_bottom' => 4]);
        $list = fn (string $dataset) => F::block('details', ['dataset' => $dataset, 'font_size' => 14, 'label_width' => 70, 'margin_bottom' => 8]);

        return [
            'name' => 'bilan',
            'kind' => DocumentType::MAIL,
            'label' => 'Bilan des statistiques',
            'description' => 'Bilan envoyé selon le calendrier choisi, ou par « Envoyer maintenant ».',
            'variables' => [
                'periode' => ['Période', 'du 23/11 au 29/11'],
                'debut' => ['Premier jour (jj/mm)', '23/11'],
                'fin' => ['Dernier jour (jj/mm)', '29/11'],
                'reservations' => ['Nombre de réservations', '42 réservations'],
                'personnes' => ['Nombre de personnes différentes', '31 élèves différents'],
                'annulations' => ['Nombre d\'annulations', '3 annulations'],
                'evolution' => ['Évolution par rapport à la période précédente (vide sans comparaison)', '+12 % par rapport à la période précédente de même durée (37).'],
                'avec_reservations' => ['« oui » s\'il y a des réservations', 'oui'],
                'compte' => ['« oui » si le bilan part à un compte (sinon à une adresse choisie)', 'oui'],
                'lien' => ['Adresse des statistiques de la période', 'https://exemple.fr/admin/p/statistiques'],
                'profil' => ['Adresse de « Mon profil »', 'https://exemple.fr/profile'],
            ],
            'datasets' => [
                'par_ressource' => ['label' => 'Par ressource (5 premières)', 'kind' => 'details'],
                'par_jour' => ['label' => 'Par jour de la semaine', 'kind' => 'details'],
            ],
            'defaultDesign' => fn () => F::design('Bilan du {{ debut }} au {{ fin }} - {{ site }}', 'Bilan des statistiques', [
                F::block('text', ['html' => '<p>Période {{ periode }}.</p><p><strong>{{ reservations }}</strong>, <strong>{{ personnes }}</strong>, {{ annulations }}.<br>{{ evolution }}</p>']),
                $title('Par ressource'),
                $list('par_ressource'),
                $title('Par jour'),
                $list('par_jour'),
                F::block('button', ['label' => 'Voir les statistiques', 'url' => '{{ lien }}', 'padding_top' => 14, 'padding_bottom' => 14]),
                F::block('text', ['html' => '<p>Vous recevez ce bilan car votre rôle a la permission « Recevoir le bilan par e-mail ». Vous pouvez le désactiver dans <a href="{{ profil }}">Mon profil &gt; E-mails</a>.</p>',
                    'font_size' => 13, 'color' => '#6b7280', 'show_if' => 'compte', 'margin_bottom' => 0]),
                F::block('text', ['html' => '<p>Cette adresse a été choisie par l\'administrateur du site pour recevoir le bilan.</p>', 'font_size' => 13, 'color' => '#6b7280',
                    'show_if' => 'compte', 'show_when' => 'empty']),
            ]),
            'sample' => fn () => new DocumentData([
                'periode' => 'du 23/11 au 29/11', 'debut' => '23/11', 'fin' => '29/11', 'reservations' => '42 réservations', 'personnes' => '31 élèves différents',
                'annulations' => '3 annulations', 'evolution' => '+12 % par rapport à la période précédente de même durée (37).', 'avec_reservations' => 'oui',
                'compte' => 'oui', 'lien' => route('admin.plugin.statistiques.index'), 'profil' => route('profile.edit'),
            ], [
                'par_ressource' => [['label' => 'CDI', 'value' => '30'], ['label' => 'Salle informatique', 'value' => '12']],
                'par_jour' => [['label' => 'Lundi', 'value' => '10'], ['label' => 'Mardi', 'value' => '14'], ['label' => 'Jeudi', 'value' => '18']],
            ]),
        ];
    }

    protected function documentKey(): string
    {
        return 'statistiques.bilan';
    }

    protected function documentData(): DocumentData
    {
        $report = $this->report;
        $plural = fn (int $count, string $word) => $count . ' ' . $word . ($count > 1 ? 's' : '');
        $trend = Trend::percent($report->total, $this->previousTotal);
        $details = fn (array $counts) => array_map(fn ($label, $count) => ['label' => (string) $label, 'value' => (string) $count], array_keys($counts), $counts);

        return new DocumentData([
            'periode' => $report->period->label(),
            'debut' => $report->period->from->format('d/m'),
            'fin' => $report->period->to->format('d/m'),
            'reservations' => $plural($report->total, 'réservation'),
            'personnes' => $report->people . ' ' . ($report->people > 1 ? Customization::userTermPlural() : Customization::userTerm())
                . ' différent' . ($report->people > 1 ? 's' : ''),
            'annulations' => $plural($report->cancellations, 'annulation'),
            'evolution' => $trend === null ? '' : ($trend > 0 ? '+' : '') . "{$trend} % par rapport à la période précédente de même durée ({$this->previousTotal}).",
            'avec_reservations' => $report->total > 0 ? 'oui' : '',
            'compte' => $this->toAccount ? 'oui' : '',
            'lien' => route('admin.plugin.statistiques.index', $report->period->query()),
            'profil' => route('profile.edit'),
        ], [
            'par_ressource' => $details(array_slice($report->byResource, 0, 5, true)),
            'par_jour' => $details(array_filter($report->byWeekday)),
        ]);
    }
}
