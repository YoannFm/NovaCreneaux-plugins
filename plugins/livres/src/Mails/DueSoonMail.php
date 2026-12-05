<?php

namespace NovaPlugin\Livres\Mails;

use Carbon\CarbonInterface;
use App\Documents\DocumentType;
use App\Documents\MailFrame as F;

/** Rappel quelques jours avant la date de retour ; document `livres.rappel`. */
class DueSoonMail extends LoanMail
{
    public static function document(): array
    {
        return [
            'name' => 'rappel',
            'kind' => DocumentType::MAIL,
            'label' => 'Rappel de retour d\'un livre',
            'description' => 'Envoyé avant la date de retour d\'un livre emprunté (réglage de l\'extension, si la personne le veut).',
            'variables' => self::variables('Date de retour'),
            'datasets' => self::datasets(),
            'defaultDesign' => fn () => F::design('À rendre le {{ date }} : {{ livre }} - {{ site }}', 'Pensez à rendre votre livre', [
                F::block('text', ['html' => '<p>Bonjour <strong>{{ eleve }}</strong>,</p><p>Le livre que vous avez emprunté est à rendre le <strong>{{ date }}</strong> :</p>', 'margin_bottom' => 4]),
                F::block('details', ['dataset' => 'livre']),
                F::block('button', ['label' => 'Voir mes livres', 'url' => '{{ lien }}', 'padding_top' => 14, 'padding_bottom' => 14]),
                self::optOutNote(),
            ]),
            'sample' => fn () => self::sample(),
        ];
    }

    protected function documentKey(): string
    {
        return 'livres.rappel';
    }

    protected function date(): CarbonInterface
    {
        return $this->loan->due_on;
    }
}
