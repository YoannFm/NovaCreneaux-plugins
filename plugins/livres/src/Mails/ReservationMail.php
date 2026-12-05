<?php

namespace NovaPlugin\Livres\Mails;

use Carbon\CarbonInterface;
use App\Documents\DocumentType;
use App\Documents\MailFrame as F;

/** Reservation en ligne enregistree, avec la date limite pour venir chercher le livre ; document `livres.reservation`. */
class ReservationMail extends LoanMail
{
    public static function document(): array
    {
        return [
            'name' => 'reservation',
            'kind' => DocumentType::MAIL,
            'label' => 'Livre réservé',
            'description' => 'Envoyé quand une personne réserve un livre en ligne (si elle le veut).',
            'variables' => self::variables('Date limite pour venir le chercher'),
            'datasets' => self::datasets(),
            'defaultDesign' => fn () => F::design('Livre réservé : {{ livre }} - {{ site }}', 'Votre livre est réservé', [
                F::block('text', ['html' => '<p>Bonjour <strong>{{ eleve }}</strong>,</p><p>Vous avez réservé :</p>', 'margin_bottom' => 4]),
                F::block('details', ['dataset' => 'livre']),
                F::block('text', ['html' => '<p>Venez le chercher avant le <strong>{{ date }}</strong> : passé ce jour, la réservation est annulée.</p>', 'padding_top' => 4, 'margin_bottom' => 0]),
                F::block('button', ['label' => 'Voir mes livres', 'url' => '{{ lien }}', 'padding_top' => 14, 'padding_bottom' => 14]),
                self::optOutNote(),
            ]),
            'sample' => fn () => self::sample(),
        ];
    }

    protected function documentKey(): string
    {
        return 'livres.reservation';
    }

    protected function date(): CarbonInterface
    {
        return $this->loan->pickup_until;
    }
}
