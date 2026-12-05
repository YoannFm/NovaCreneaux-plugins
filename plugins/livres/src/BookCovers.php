<?php

namespace NovaPlugin\Livres;

use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use NovaPlugin\Livres\Models\Book;

/**
 * Couvertures des livres, gardees sur le serveur et servies par le site : le navigateur des visiteurs ne contacte
 * aucun autre serveur. Telechargees d'apres l'ISBN (Open Library, puis la vignette de Google Books) ou envoyees par
 * le personnel. Un fichier n'est garde que si son contenu est une image (le nom envoye ne compte pas).
 *
 * L'adresse d'une couverture est son nom sans extension : un serveur web qui sert lui-meme les adresses en .jpg ou
 * .png (fichiers statiques) repondait 404 sans passer par le site. Le nom complet reste accepte (adresses de 1.1.0).
 */
class BookCovers
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    public const OPEN_LIBRARY = 'https://covers.openlibrary.org/b/isbn/%s-M.jpg';
    /** Seules adresses de vignettes acceptees dans une reponse de Google Books */
    public const GOOGLE_HOSTS = ['books.google.com', 'books.googleusercontent.com'];
    private const MIME = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
    public const NAME = 'cover_[a-f0-9]{16}\.(jpg|png|gif|webp)';
    /** Adresse d'une couverture dans une route : son nom, avec ou sans extension */
    public const ADDRESS = 'cover_[a-f0-9]{16}(\.(jpg|png|gif|webp))?';
    private const TIMEOUT = 5;

    public function __construct(private string $directory) {}

    public function path(?string $name): ?string
    {
        if ($name === null || preg_match('/^' . self::NAME . '$/', $name) !== 1) {
            return null;
        }
        $path = "{$this->directory}/{$name}";

        return is_file($path) ? $path : null;
    }

    /** Adresse d'une couverture : son nom sans extension. */
    public static function address(string $name): string
    {
        return pathinfo($name, PATHINFO_FILENAME);
    }

    /** Fichier d'une adresse (avec ou sans extension), ou null s'il n'existe pas. */
    public function find(string $address): ?string
    {
        $names = str_contains($address, '.') ? [$address] : array_map(fn (string $extension) => "{$address}.{$extension}", array_keys(self::MIME));
        foreach ($names as $name) {
            if ($path = $this->path($name)) {
                return $path;
            }
        }

        return null;
    }

    /** Couverture envoyee depuis le formulaire (deja verifiee par `isImage`). */
    public function upload(Book $book, UploadedFile $file): bool
    {
        return $this->replace($book, (string) file_get_contents($file->getRealPath()));
    }

    /** Le fichier envoye est-il vraiment une image acceptee (son contenu, pas son nom ni le type annonce) ? */
    public static function isImage(UploadedFile $file): bool
    {
        return self::extension((string) file_get_contents($file->getRealPath())) !== null;
    }

    /** Couverture retiree a la main : elle n'est plus cherchee d'apres l'ISBN. */
    public function remove(Book $book): void
    {
        $this->delete($book->cover);
        $book->forceFill(['cover' => null, 'cover_checked_at' => now()])->save();
    }

    /** Cherche la couverture d'apres l'ISBN ; la recherche est notee, trouvee ou non (`cover_checked_at`). */
    public function fetch(Book $book): bool
    {
        $image = $book->isbn === null ? null : $this->download($book->isbn);
        $found = $image !== null && $this->replace($book, $image);
        $book->forceFill(['cover_checked_at' => now()])->save();

        return $found;
    }

    /**
     * Image de la couverture d'un ISBN (deja normalise), ou rien. Une image trouvee est gardee une heure : l'apercu du
     * formulaire puis l'enregistrement du livre ne la telechargent qu'une fois.
     */
    public function download(string $isbn): ?string
    {
        $key = "plugin-livres-cover-{$isbn}";
        if (is_string($cached = Cache::get($key))) {
            return base64_decode($cached);
        }
        // Google Books n'est interroge que si Open Library n'a pas la couverture
        $sources = [fn () => $this->get(sprintf(self::OPEN_LIBRARY, $isbn), ['default' => 'false']), fn () => $this->googleThumbnail($isbn)];
        foreach ($sources as $source) {
            $bytes = $source()?->body();
            if ($bytes !== null && self::extension($bytes) !== null) {
                Cache::put($key, base64_encode($bytes), now()->addHour());

                return $bytes;
            }
        }

        return null;
    }

    /** Type de l'image (contenu deja verifie par `download` ou `isImage`). */
    public static function mime(string $bytes): string
    {
        $extension = self::extension($bytes);

        return $extension === null ? 'application/octet-stream' : self::MIME[$extension];
    }

    /** Tache de chaque heure : quelques couvertures manquantes (livres importes), jamais deux fois le meme livre. */
    public function fetchMissing(int $limit = 20): void
    {
        Book::whereNotNull('isbn')->whereNull('cover')->whereNull('cover_checked_at')->orderBy('id')->limit($limit)->get()
            ->each(fn (Book $book) => $this->fetch($book));
    }

    public function delete(?string $name): void
    {
        if ($path = $this->path($name)) {
            @unlink($path);
        }
    }

    private function replace(Book $book, string $bytes): bool
    {
        $extension = self::extension($bytes);
        if ($extension === null) {
            return false;
        }
        if (! is_dir($this->directory)) {
            mkdir($this->directory, 0755, true);
        }
        $name = 'cover_' . bin2hex(random_bytes(8)) . ".{$extension}";
        file_put_contents("{$this->directory}/{$name}", $bytes);
        $this->delete($book->cover);
        $book->forceFill(['cover' => $name])->save();

        return true;
    }

    private static function extension(string $bytes): ?string
    {
        $extension = array_search((string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes), self::MIME, true);

        return $extension !== false && strlen($bytes) <= self::MAX_BYTES && @getimagesizefromstring($bytes) !== false ? $extension : null;
    }

    /** Vignette de Google Books, seulement depuis ses propres serveurs. */
    private function googleThumbnail(string $isbn): ?Response
    {
        $url = $this->get(IsbnLookup::GOOGLE_BOOKS, ['q' => "isbn:{$isbn}"])?->json('items.0.volumeInfo.imageLinks.thumbnail');
        if (! is_string($url)) {
            return null;
        }
        $url = preg_replace('#^http://#', 'https://', $url);

        return in_array(parse_url($url, PHP_URL_HOST), self::GOOGLE_HOSTS, true) ? $this->get($url) : null;
    }

    private function get(string $url, array $query = []): ?Response
    {
        try {
            // Open Library sert ses couvertures par redirection : quelques-unes, en https seulement
            $response = Http::timeout(self::TIMEOUT)->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['https']]])
                ->get($url, $query === [] ? null : $query);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        return $response->successful() ? $response : null;
    }
}
