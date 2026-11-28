<?php

namespace NovaPlugin\Attente;

use App\Documents\DocumentData;
use App\Documents\DocumentType;
use App\Documents\MailFrame as F;
use App\Mail\DocumentMail;
use NovaPlugin\Attente\Models\Entry;

/** Une place s'est liberee sur un creneau ou la personne attend (mode « prevenir ») ; document `attente.place`. */
class PlaceFreedMail extends DocumentMail
{
    public function __construct(public Entry $entry) {}

    /** Description du document, declaree par le fournisseur : `$this->document(...PlaceFreedMail::document())`. */
    public static function document(): array
    {
        return [
            'name' => 'place',
            'kind' => DocumentType::MAIL,
            'label' => 'Place libérée',
            'description' => 'Envoyé quand une place se libère sur un créneau où la personne attend.',
            'variables' => [
                'eleve' => ['Nom de la personne', 'Léa Dubois'],
                'ressource' => ['Ressource', 'CDI'],
                'creneau' => ['Créneau', 'Midi'],
                'horaire' => ['Horaire', '12:00 - 13:00'],
                'date' => ['Date de la séance', 'jeudi 26 novembre 2026'],
                'lien' => ['Adresse de la page de réservation', 'https://exemple.fr/reservations'],
                'profil' => ['Adresse de « Mon profil »', 'https://exemple.fr/profile'],
            ],
            'datasets' => ['place' => ['label' => 'Créneau libéré', 'kind' => 'details']],
            'defaultDesign' => fn () => F::design("Une place s'est libérée - {{ site }}", "Une place s'est libérée", [
                F::block('text', ['html' => '<p>Bonjour <strong>{{ eleve }}</strong>,</p><p>Une place s\'est libérée sur un créneau où vous êtes en liste d\'attente :</p>', 'margin_bottom' => 4]),
                F::block('details', ['dataset' => 'place']),
                F::block('text', ['html' => '<p>La première personne qui la réserve l\'obtient.</p>', 'padding_top' => 4, 'margin_bottom' => 0]),
                F::block('button', ['label' => 'Réserver', 'url' => '{{ lien }}', 'padding_top' => 14, 'padding_bottom' => 14]),
                F::note('<p>Vous ne souhaitez plus recevoir ces e-mails ? Désactivez-les dans <a href="{{ profil }}">Mon profil &gt; E-mails</a>.</p>', 13, '#6b7280'),
            ]),
            'sample' => fn () => new DocumentData(['eleve' => 'Léa Dubois', 'ressource' => 'CDI', 'creneau' => 'Midi', 'horaire' => '12:00 - 13:00',
                'date' => 'jeudi 26 novembre 2026', 'lien' => route('reservations.index'), 'profil' => route('profile.edit')], ['place' => self::details('CDI', 'Midi (12:00 - 13:00)', 'jeudi 26 novembre 2026')]),
        ];
    }

    protected function documentKey(): string
    {
        return 'attente.place';
    }

    protected function documentData(): DocumentData
    {
        $slot = $this->entry->slot;
        $hours = substr($slot->start_time, 0, 5) . ' - ' . substr($slot->end_time, 0, 5);
        $date = $this->entry->reservation_date->isoFormat('dddd D MMMM YYYY');

        return new DocumentData([
            'eleve' => $this->entry->user->name, 'ressource' => $slot->resource->name, 'creneau' => $slot->name, 'horaire' => $hours,
            'date' => $date, 'lien' => route('reservations.index'), 'profil' => route('profile.edit'),
        ], ['place' => self::details($slot->resource->name, "{$slot->name} ({$hours})", $date)]);
    }

    private static function details(string $resource, string $slot, string $date): array
    {
        return [['label' => 'Ressource', 'value' => $resource], ['label' => 'Créneau', 'value' => $slot], ['label' => 'Date', 'value' => $date]];
    }
}
