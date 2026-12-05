<?php

namespace NovaPlugin\Livres\Mails;

use Carbon\CarbonInterface;
use App\Documents\DocumentData;
use App\Documents\MailFrame as F;
use App\Mail\DocumentMail;
use NovaPlugin\Livres\Models\Loan;

/** E-mails d'un pret : memes variables et meme liste de details (livre, ressource, date utile). */
abstract class LoanMail extends DocumentMail
{
    public function __construct(public Loan $loan) {}

    /** La date de l'e-mail : a venir chercher avant, ou a rendre le. */
    abstract protected function date(): CarbonInterface;

    protected function documentData(): DocumentData
    {
        $book = $this->loan->book;
        $date = $this->date()->isoFormat('dddd D MMMM YYYY');

        return self::data($this->loan->user->name, $book->title, (string) $book->author, $book->resource->name, $date,
            route('plugin.livres.index'), route('profile.edit'));
    }

    protected static function variables(string $dateLabel): array
    {
        return [
            'eleve' => ['Nom de la personne', 'Léa Dubois'],
            'livre' => ['Titre du livre', 'Le Petit Prince'],
            'auteur' => ['Auteur', 'Antoine de Saint-Exupéry'],
            'ressource' => ['Ressource', 'CDI'],
            'date' => [$dateLabel, 'vendredi 18 décembre 2026'],
            'lien' => ['Adresse de la page Livres', 'https://exemple.fr/ext/livres'],
            'profil' => ['Adresse de « Mon profil »', 'https://exemple.fr/profile'],
        ];
    }

    protected static function sample(): DocumentData
    {
        return self::data('Léa Dubois', 'Le Petit Prince', 'Antoine de Saint-Exupéry', 'CDI', 'vendredi 18 décembre 2026',
            route('plugin.livres.index'), route('profile.edit'));
    }

    protected static function datasets(): array
    {
        return ['livre' => ['label' => 'Le livre', 'kind' => 'details']];
    }

    /** Pied de page des e-mails que chacun peut refuser. */
    protected static function optOutNote(): array
    {
        return F::note('<p>Vous ne souhaitez plus recevoir ces e-mails ? Désactivez-les dans <a href="{{ profil }}">Mon profil &gt; E-mails</a>.</p>', 13, '#6b7280');
    }

    private static function data(string $name, string $title, string $author, string $resource, string $date, string $link, string $profile): DocumentData
    {
        return new DocumentData(
            ['eleve' => $name, 'livre' => $title, 'auteur' => $author, 'ressource' => $resource, 'date' => $date, 'lien' => $link, 'profil' => $profile],
            ['livre' => array_values(array_filter([
                ['label' => 'Livre', 'value' => $title],
                $author === '' ? null : ['label' => 'Auteur', 'value' => $author],
                ['label' => 'Où', 'value' => $resource],
            ]))],
        );
    }
}
