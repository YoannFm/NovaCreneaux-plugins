<?php

namespace NovaPlugin\Livres;

use App\Models\Resource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use NovaPlugin\Livres\Models\Book;
use NovaPlugin\Livres\Models\Copy;

/**
 * Export et import du catalogue d'une ressource en JSON (reprise d'un autre site : un fichier par ressource), import
 * d'un CSV (tableur, logiciel documentaire : `CatalogCsv`). L'import ajoute et met a jour, sans rien supprimer : un livre deja present (meme ISBN, ou a
 * defaut meme titre et meme auteur) prend les valeurs du fichier ; un exemplaire deja connu (meme code) est garde.
 * Tout ou rien : un fichier avec un livre invalide n'importe rien. Les prets ne partent jamais.
 */
class CatalogTransfer
{
    public const FORMAT = 'novacreneaux-livres';
    public const VERSION = 1;
    public const MAX_BOOKS = 5000;
    private const FIELDS = ['title', 'author', 'isbn', 'publisher', 'edition', 'quantity'];

    public function export(Resource $resource): array
    {
        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'books' => Book::where('resource_id', $resource->id)->with('copies')->orderBy('title')->get()
                ->map(fn (Book $book) => $book->only(self::FIELDS) + ['copies' => $book->copies->pluck('code')->all()])->all(),
        ];
    }

    /**
     * Fichier JSON (export du site) ou CSV, reconnu a son contenu.
     *
     * @return array{added: int, updated: int, copies: int}
     * @throws \InvalidArgumentException fichier illisible ou invalide (message pour l'administrateur)
     */
    public function import(Resource $resource, string $content): array
    {
        $books = str_starts_with(ltrim($content, "\xEF\xBB\xBF \t\r\n"), '{')
            ? self::normalized(self::jsonBooks($content), 'livre n°')
            : self::normalized(CatalogCsv::books($content), 'ligne');

        return DB::transaction(function () use ($resource, $books) {
            $report = ['added' => 0, 'updated' => 0, 'copies' => 0];
            foreach ($books as $row) {
                $book = $this->match($resource, $row);
                // Un champ absent du fichier garde la valeur enregistree (ou celle d'origine pour un nouveau livre)
                $book->fill(array_filter(array_intersect_key($row, array_flip(self::FIELDS)), fn ($value) => $value !== null)
                    + ['resource_id' => $resource->id]);
                $report[$book->exists ? 'updated' : 'added']++;
                $book->save();
                foreach ($row['copies'] as $code) {
                    $report['copies'] += Copy::firstOrCreate(['book_id' => $book->id, 'code' => $code])->wasRecentlyCreated ? 1 : 0;
                }
            }

            return $report;
        });
    }

    /** @return array<int, mixed> livres du fichier, numerotes a partir de 1 */
    private static function jsonBooks(string $json): array
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ($data['format'] ?? null) !== self::FORMAT || ($data['version'] ?? null) !== self::VERSION) {
            throw new \InvalidArgumentException('Ce fichier n\'est pas un export de livres.');
        }
        $books = $data['books'] ?? null;
        if (! is_array($books) || ! array_is_list($books)) {
            throw new \InvalidArgumentException('Fichier refusé : la liste des livres manque.');
        }

        return $books === [] ? [] : array_combine(range(1, count($books)), $books);
    }

    /**
     * Livres du fichier valides, ISBN normalises ; sinon l'erreur du premier livre refuse.
     * @param array<int, mixed> $books numero du livre ou de sa ligne => livre
     */
    private static function normalized(array $books, string $where): array
    {
        if (count($books) > self::MAX_BOOKS) {
            throw new \InvalidArgumentException('Fichier refusé : ' . self::MAX_BOOKS . ' livres au plus par import.');
        }
        $rules = Book::rules() + ['copies' => ['array', 'max:500'], 'copies.*' => ['required', 'string', 'max:' . Copy::CODE_MAX]];

        return array_map(function (mixed $book, int $number) use ($rules, $where) {
            $refuse = fn (string $why) => new \InvalidArgumentException("Fichier refusé : {$where} {$number}, {$why}");
            $row = array_map(self::clean(...), is_array($book) ? array_intersect_key($book, array_flip([...self::FIELDS, 'copies'])) : []);
            if (is_array($row['copies'] ?? null)) {
                $row['copies'] = array_values(array_unique(array_map(self::clean(...), $row['copies']), SORT_REGULAR));
            }
            if (is_string($row['isbn'] ?? null)) {
                $row['isbn'] = Isbn::normalize($row['isbn']) ?? throw $refuse('ISBN invalide.');
            }
            $validator = Validator::make($row, $rules);
            if ($validator->fails()) {
                throw $refuse($validator->errors()->first());
            }

            return $row + array_fill_keys(self::FIELDS, null) + ['copies' => []];
        }, $books, array_keys($books));
    }

    /** Texte sans espaces autour ; un texte vide ne compte pas. */
    private static function clean(mixed $value): mixed
    {
        return is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value;
    }

    private function match(Resource $resource, array $row): Book
    {
        $books = fn () => Book::where('resource_id', $resource->id);
        $sameTitle = fn () => $books()->where('title', $row['title'])->where('author', $row['author']);
        if ($row['isbn'] === null) {
            return $sameTitle()->first() ?? new Book();
        }

        // Un livre deja enregistre avec un autre ISBN est une autre edition
        return $books()->where('isbn', $row['isbn'])->first() ?? $sameTitle()->whereNull('isbn')->first() ?? new Book();
    }
}
