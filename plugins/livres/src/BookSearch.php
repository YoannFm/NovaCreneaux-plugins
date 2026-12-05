<?php

namespace NovaPlugin\Livres;

use NovaPlugin\Livres\Models\Book;
use NovaPlugin\Livres\Models\Catalog;

/** Suggestions de la recherche d'un livre (administration et page Livres) : titre, auteur et disponibilite. */
final class BookSearch
{
    public const MIN_LENGTH = 2;
    public const LIMIT = 10;

    /** @return list<array{id: int, label: string, detail: string, warn: bool, image: ?string}> */
    public static function suggestions(Catalog $catalog, string $term): array
    {
        $term = mb_substr(trim($term), 0, 100);
        if (mb_strlen($term) < self::MIN_LENGTH) {
            return [];
        }

        return Book::where('resource_id', $catalog->resource_id)->withStock()->search($term)->orderBy('title')->limit(self::LIMIT)->get()
            ->map(function (Book $book) use ($catalog) {
                $available = $book->available($catalog);

                return ['id' => $book->id, 'label' => $book->label(), 'warn' => $available === 0, 'image' => $book->coverUrl(),
                    'detail' => $available === 0 ? 'Indisponible' : "{$available} disponible" . ($available > 1 ? 's' : '')];
            })->all();
    }
}
