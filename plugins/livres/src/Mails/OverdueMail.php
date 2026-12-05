<?php

namespace NovaPlugin\Livres\Mails;

use Carbon\CarbonInterface;
use App\Documents\DocumentType;
use App\Documents\MailFrame as F;

/** Livre pas rendu apres sa date de retour ; document `livres.retard`. Toujours envoye (reglage de l'extension). */
class OverdueMail extends LoanMail
{
    public static function document(): array
    {
        return [
            'name' => 'retard',
            'kind' => DocumentType::MAIL,
            'label' => 'Livre en retard',
            'description' => 'Envoyé quand un livre n\'est pas rendu après sa date de retour, puis à intervalles réguliers (réglages de l\'extension).',
            'variables' => self::variables('Date de retour dépassée'),
            'datasets' => self::datasets(),
            'defaultDesign' => fn () => F::design('Livre en retard : {{ livre }} - {{ site }}', 'Un livre est en retard', [
                F::block('text', ['html' => '<p>Bonjour <strong>{{ eleve }}</strong>,</p><p>Ce livre devait être rendu le <strong>{{ date }}</strong> :</p>', 'margin_bottom' => 4]),
                F::block('details', ['dataset' => 'livre']),
                F::block('text', ['html' => '<p>Merci de le rapporter au plus vite.</p>', 'padding_top' => 4, 'margin_bottom' => 0]),
                F::block('button', ['label' => 'Voir mes livres', 'url' => '{{ lien }}', 'padding_top' => 14, 'padding_bottom' => 14]),
            ]),
            'sample' => fn () => self::sample(),
        ];
    }

    protected function documentKey(): string
    {
        return 'livres.retard';
    }

    protected function date(): CarbonInterface
    {
        return $this->loan->due_on;
    }
}
