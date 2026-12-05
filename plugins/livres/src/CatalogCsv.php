<?php

namespace NovaPlugin\Livres;

use App\Support\CsvReader;
use Illuminate\Support\Str;

/**
 * Livres d'un CSV exporte d'un tableur ou d'un logiciel documentaire, au format des livres de l'import JSON.
 *
 * La premiere ligne nomme les colonnes (`COLUMNS`, sans accents ni majuscules ni ponctuation) ; les autres colonnes
 * sont ignorees, le titre est obligatoire. Une ligne par livre ou une ligne par exemplaire : les lignes d'un meme livre
 * (meme ISBN, ou a defaut meme titre et meme auteur) sont regroupees, leurs codes d'exemplaire reunis. Avec une colonne
 * de codes, le nombre de livres est celui des codes, sauf colonne de quantite (additionnee).
 */
final class CatalogCsv
{
    /** Champ => noms de colonne acceptes. */
    public const COLUMNS = [
        'title' => ['titre', 'title', 'titreprincipal'],
        'author' => ['auteur', 'auteurs', 'author', 'authors', 'auteurprincipal'],
        'isbn' => ['isbn', 'isbn13', 'isbn10', 'ean', 'ean13', 'gtin', 'isbnean'],
        'publisher' => ['editeur', 'editeurs', 'publisher', 'maisondedition'],
        'edition' => ['annee', 'anneededition', 'anneedepublication', 'datededition', 'datedepublication', 'date', 'edition', 'year'],
        'quantity' => ['quantite', 'quantity', 'nombre', 'exemplaires', 'nombredexemplaires', 'nbexemplaires'],
        'copies' => ['codebarre', 'codebarres', 'codebarreexemplaire', 'codebarresexemplaire', 'codeexemplaire', 'exemplaire', 'inventaire', 'numerodinventaire', 'copies'],
    ];

    /** Plusieurs codes d'exemplaire dans une meme cellule. */
    private const COPY_SEPARATOR = '|';

    /**
     * @return array<int, array> livres, par numero de leur premiere ligne
     * @throws \InvalidArgumentException fichier sans en-tete reconnu, ligne invalide
     */
    public static function books(string $content): array
    {
        $rows = CsvReader::rows($content);
        $columns = self::columns($rows[array_key_first($rows)] ?? []);
        unset($rows[array_key_first($rows)]); // pas array_shift : il renumerote les lignes
        $books = [];
        $lines = []; // cle de regroupement => numero de la premiere ligne du livre
        foreach ($rows as $line => $row) {
            $book = self::book($row, $columns, $line);
            $key = $book['isbn'] ?? Str::lower(($book['title'] ?? '') . "\n" . ($book['author'] ?? ''));
            $first = $lines[$key] ??= $line;
            $books[$first] = isset($books[$first]) ? self::merge($books[$first], $book) : $book;
        }

        return array_map(fn (array $book) => self::withQuantity($book, $columns), $books);
    }

    /** @return array<string, int> champ => position de sa colonne */
    private static function columns(array $header): array
    {
        $columns = [];
        foreach ($header as $position => $name) {
            $name = preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($name)));
            foreach (self::COLUMNS as $field => $names) {
                if (in_array($name, $names, true) && ! isset($columns[$field])) {
                    $columns[$field] = $position;
                }
            }
        }
        if (! isset($columns['title'])) {
            throw new \InvalidArgumentException('Fichier refusé : la première ligne doit nommer les colonnes, dont « Titre ».');
        }

        return $columns;
    }

    private static function book(array $row, array $columns, int $line): array
    {
        $cell = fn (string $field) => isset($columns[$field]) && ($row[$columns[$field]] ?? '') !== '' ? $row[$columns[$field]] : null;
        $isbn = $cell('isbn');
        $quantity = $cell('quantity');

        return [
            'title' => $cell('title'),
            'author' => $cell('author'),
            'isbn' => $isbn === null ? null : Isbn::normalize($isbn) ?? throw new \InvalidArgumentException("Fichier refusé : ligne {$line}, ISBN invalide ({$isbn})."),
            'publisher' => $cell('publisher'),
            'edition' => IsbnLookup::year($cell('edition')),
            'quantity' => $quantity === null ? null : (ctype_digit($quantity) ? (int) $quantity
                : throw new \InvalidArgumentException("Fichier refusé : ligne {$line}, quantité invalide ({$quantity}).")),
            'copies' => array_values(array_filter(array_map('trim', explode(self::COPY_SEPARATOR, $cell('copies') ?? '')), 'strlen')),
        ];
    }

    /** Ligne suivante d'un meme livre : les champs encore vides se completent, codes et quantites s'ajoutent. */
    private static function merge(array $book, array $next): array
    {
        foreach ($next as $field => $value) {
            $book[$field] = match ($field) {
                'copies' => [...$book['copies'], ...$value],
                'quantity' => $value === null ? $book['quantity'] : ($book['quantity'] ?? 0) + $value,
                default => $book[$field] ?? $value,
            };
        }

        return $book;
    }

    private static function withQuantity(array $book, array $columns): array
    {
        $book['copies'] = array_values(array_unique($book['copies']));
        if (! isset($columns['quantity']) && isset($columns['copies']) && $book['copies'] !== []) {
            $book['quantity'] = count($book['copies']);
        }

        return $book;
    }
}
