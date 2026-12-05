<?php

namespace NovaPlugin\Livres;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Titre, auteur, editeur et annee d'edition d'un livre d'apres son ISBN : Open Library, puis Google Books si le livre n'y est
 * pas. Services gratuits et sans cle ; seul l'ISBN leur est envoye. Reponse gardee un jour, « pas trouve » compris,
 * sauf si un service n'a pas repondu (on reessaiera).
 */
class IsbnLookup
{
    public const OPEN_LIBRARY = 'https://openlibrary.org/api/books';
    public const GOOGLE_BOOKS = 'https://www.googleapis.com/books/v1/volumes';
    private const TIMEOUT = 5;

    private bool $unreachable = false;

    /** @return ?array{isbn: string, title: string, author: ?string, publisher: ?string, edition: ?string} */
    public function find(string $isbn): ?array
    {
        $key = "plugin-livres-isbn-{$isbn}";
        $found = Cache::get($key);
        if (! is_array($found)) {
            $this->unreachable = false;
            $found = ['book' => $this->openLibrary($isbn) ?? $this->googleBooks($isbn)];
            if ($found['book'] !== null || ! $this->unreachable) {
                Cache::put($key, $found, now()->addDay());
            }
        }

        return $found['book'] === null ? null : ['isbn' => $isbn] + $found['book'];
    }

    private function openLibrary(string $isbn): ?array
    {
        $book = $this->get(self::OPEN_LIBRARY, ['bibkeys' => "ISBN:{$isbn}", 'format' => 'json', 'jscmd' => 'data'])["ISBN:{$isbn}"] ?? null;

        return self::book($book['title'] ?? null, array_column($book['authors'] ?? [], 'name'),
            $book['publishers'][0]['name'] ?? null, $book['publish_date'] ?? null);
    }

    private function googleBooks(string $isbn): ?array
    {
        $book = $this->get(self::GOOGLE_BOOKS, ['q' => "isbn:{$isbn}"])['items'][0]['volumeInfo'] ?? null;
        $title = isset($book['title']) ? trim($book['title'] . (isset($book['subtitle']) ? " : {$book['subtitle']}" : '')) : null;

        return self::book($title, $book['authors'] ?? [], $book['publisher'] ?? null, $book['publishedDate'] ?? null);
    }

    /** Reponse JSON, ou rien si le service ne repond pas (le livre se remplit alors a la main). */
    private function get(string $url, array $query): array
    {
        try {
            $response = Http::timeout(self::TIMEOUT)->acceptJson()->get($url, $query);
        } catch (\Throwable $e) {
            report($e);
            $this->unreachable = true;

            return [];
        }
        if ($response->serverError() || $response->status() === 429) {
            $this->unreachable = true;
        }

        return $response->successful() && is_array($response->json()) ? $response->json() : [];
    }

    private static function book(mixed $title, mixed $authors, mixed $publisher, mixed $date): ?array
    {
        if (! is_string($title) || trim($title) === '') {
            return null;
        }
        $text = fn (mixed $value, int $max) => is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, $max) : null;
        $authors = is_array($authors) ? array_filter($authors, 'is_string') : [];

        return [
            'title' => $text($title, 255),
            'author' => $text(implode(', ', $authors), 255),
            'publisher' => $text($publisher, 255),
            'edition' => self::year($date),
        ];
    }

    /** Les services donnent une annee ou une date entiere (« March 5, 2007 », « 2007-03-05 ») : seule l'annee est gardee. */
    private static function year(mixed $date): ?string
    {
        return is_string($date) && preg_match('/\b(1[5-9]|20)\d{2}\b/', $date, $match) ? $match[0] : null;
    }
}
