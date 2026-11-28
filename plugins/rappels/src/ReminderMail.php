<?php

namespace NovaPlugin\Rappels;

use App\Documents\DocumentData;
use App\Documents\DocumentType;
use App\Documents\MailFrame as F;
use App\Documents\SiteDocuments;
use App\Mail\DocumentMail;
use App\Models\Reservation;

/** Rappel d'une seance : modele personnalisable dans Admin > Modeles (document `rappels.rappel`). */
class ReminderMail extends DocumentMail
{
    public function __construct(public Reservation $reservation) {}

    /** Description du document, declaree par le fournisseur : `$this->document(...ReminderMail::document())`. */
    public static function document(): array
    {
        return [
            'name' => 'rappel',
            'kind' => DocumentType::MAIL,
            'label' => 'Rappel de réservation',
            'description' => 'Envoyé avant chaque séance réservée (si la personne le veut).',
            'variables' => [
                'eleve' => ['Nom de la personne', 'Léa Dubois'],
                'ressource' => ['Ressource', 'CDI'],
                'creneau' => ['Créneau', 'Midi'],
                'date' => ['Date de la séance', 'jeudi 26 novembre 2026'],
                'horaire' => ['Horaire', '12:00 - 13:00'],
                'quand' => ['« aujourd\'hui » ou « demain »', 'demain'],
                'annuler_avant' => ['Heure limite pour annuler (vide si dépassée)', 'jeudi 26 novembre à 11:00'],
                'lien' => ['Adresse de « Mes réservations »', 'https://exemple.fr/mes-reservations'],
                'profil' => ['Adresse de « Mon profil »', 'https://exemple.fr/profile'],
            ],
            'datasets' => ['reservation' => ['label' => 'Détail de la réservation', 'kind' => 'details']],
            'defaultDesign' => fn () => F::design('Rappel : votre réservation {{ quand }} - {{ site }}', 'Rappel de votre réservation', [
                F::block('text', ['html' => '<p>Bonjour <strong>{{ eleve }}</strong>,</p><p>Vous avez réservé :</p>', 'margin_bottom' => 4]),
                F::block('details', ['dataset' => 'reservation']),
                F::block('text', ['html' => '<p>Horaire : <strong>{{ horaire }}</strong></p>', 'padding_top' => 4, 'margin_bottom' => 0]),
                F::block('text', ['html' => '<p>Vous ne pourrez pas venir ? Annulez avant le {{ annuler_avant }} pour libérer la place.</p>', 'show_if' => 'annuler_avant', 'margin_bottom' => 0]),
                F::block('button', ['label' => 'Voir mes réservations', 'url' => '{{ lien }}', 'padding_top' => 14, 'padding_bottom' => 14]),
                F::note('<p>Vous ne souhaitez plus recevoir ces rappels ? Désactivez-les dans <a href="{{ profil }}">Mon profil &gt; E-mails</a>.</p>', 13, '#6b7280'),
            ]),
            'sample' => fn () => new DocumentData(['eleve' => 'Léa Dubois', 'ressource' => 'CDI', 'creneau' => 'Midi', 'date' => 'jeudi 26 novembre 2026',
                'horaire' => '12:00 - 13:00', 'quand' => 'demain', 'annuler_avant' => 'jeudi 26 novembre à 11:00', 'lien' => route('reservations.my'), 'profil' => route('profile.edit')],
                ['reservation' => [['label' => 'Ressource', 'value' => 'CDI'], ['label' => 'Créneau', 'value' => 'Midi'], ['label' => 'Date', 'value' => 'jeudi 26 novembre 2026']]]),
        ];
    }

    protected function documentKey(): string
    {
        return 'rappels.rappel';
    }

    protected function documentData(): DocumentData
    {
        $until = $this->reservation->cancellableUntil();

        return SiteDocuments::reservationData($this->reservation, [
            'quand' => $this->reservation->reservation_date->isToday() ? "aujourd'hui" : 'demain',
            'annuler_avant' => $until->isFuture() ? $until->isoFormat('dddd D MMMM [à] HH:mm') : '',
            'lien' => route('reservations.my'),
            'profil' => route('profile.edit'),
        ]);
    }
}
