<?php

namespace NovaPlugin\Livres\Http;

use App\Models\Resource;
use App\Services\ActivityLogger;
use App\Support\RequestText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use NovaPlugin\Livres\BookCovers;
use NovaPlugin\Livres\BookSearch;
use NovaPlugin\Livres\CatalogTransfer;
use NovaPlugin\Livres\Isbn;
use NovaPlugin\Livres\IsbnLookup;
use NovaPlugin\Livres\Models\Book;
use NovaPlugin\Livres\Models\Catalog;
use NovaPlugin\Livres\Models\Copy;

/** Catalogue d'une ressource dans l'administration : livres, exemplaires, ISBN, import et export. */
class BookController extends Controller
{
    /** Suggestions pour le nouveau pret (JSON ; une recherche trop courte ne renvoie rien). */
    public function search(Request $request): JsonResponse
    {
        $resource = Resource::find((int) RequestText::get($request, 'ressource'));

        return response()->json($resource ? BookSearch::suggestions(Catalog::for($resource), RequestText::get($request, 'q')) : []);
    }

    /** Titre, auteur, editeur et edition d'apres l'ISBN (JSON). */
    public function isbn(Request $request, IsbnLookup $lookup): JsonResponse
    {
        $isbn = Isbn::normalize(RequestText::get($request, 'isbn'));
        if ($isbn === null) {
            return response()->json(['message' => 'ISBN invalide : 10 ou 13 chiffres.'], 422);
        }

        return ($book = $lookup->find($isbn)) === null
            ? response()->json(['message' => 'Livre introuvable : remplissez-le à la main.'], 404)
            : response()->json($book);
    }

    /**
     * Apercu de la couverture d'apres l'ISBN, pendant la saisie : l'image passe par le site (le navigateur ne contacte
     * aucun autre serveur) et reste en cache pour l'enregistrement du livre.
     */
    public function isbnCover(Request $request, BookCovers $covers): Response
    {
        $isbn = Isbn::normalize(RequestText::get($request, 'isbn'));
        $image = $isbn === null ? null : $covers->download($isbn);
        abort_if($image === null, 404);

        return response($image, 200, ['Content-Type' => BookCovers::mime($image), 'Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function store(Request $request, Resource $resource, BookCovers $covers): RedirectResponse
    {
        [$fields, $codes] = $this->validated($request, $resource);
        $book = Book::create($fields + ['resource_id' => $resource->id]);
        $this->addCopies($book, $codes);
        $this->saveCover($request, $book, $covers);
        ActivityLogger::log('Livre ajouté', "{$book->label()} - {$resource->name}");

        return $this->toPage($resource, 'Livre ajouté.');
    }

    public function update(Request $request, Book $book, BookCovers $covers): RedirectResponse
    {
        [$fields, $codes] = $this->validated($request, $book->resource, $book);
        $book->fill($fields)->save();
        $this->addCopies($book, $codes);
        $this->saveCover($request, $book, $covers);
        ActivityLogger::log('Livre modifié', "{$book->label()} - {$book->resource->name}");

        return $this->toPage($book->resource, 'Livre enregistré.', ['livre' => $book->id]);
    }

    public function destroy(Book $book, BookCovers $covers): RedirectResponse
    {
        if ($book->loans()->active()->exists()) {
            return back()->with('error', 'Ce livre est prêté ou réservé : attendez son retour avant de le supprimer.');
        }
        $book->delete();
        $covers->delete($book->cover);
        ActivityLogger::log('Livre supprimé', "{$book->label()} - {$book->resource->name}");

        return $this->toPage($book->resource, 'Livre supprimé.');
    }

    public function destroyCopy(Copy $copy): RedirectResponse
    {
        if ($copy->isOut()) {
            return back()->with('error', "L'exemplaire « {$copy->code} » est prêté : attendez son retour.");
        }
        $copy->delete();
        ActivityLogger::log('Exemplaire supprimé', "{$copy->code} - {$copy->book->label()}");

        return back()->with('success', 'Exemplaire supprimé.');
    }

    public function export(Resource $resource, CatalogTransfer $transfer): Response
    {
        ActivityLogger::log('Livres exportés', $resource->name);
        $name = 'livres-' . (Str::slug($resource->name) ?: 'ressource') . '-' . now()->format('Y-m-d') . '.json';

        return response(json_encode($transfer->export($resource), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->header('Content-Type', 'application/json')
            ->header('Content-Disposition', "attachment; filename=\"{$name}\"");
    }

    public function import(Request $request, Resource $resource, CatalogTransfer $transfer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:2048']]);
        try {
            $report = $transfer->import($resource, (string) file_get_contents($request->file('file')->getRealPath()));
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
        $summary = "{$report['added']} ajouté(s), {$report['updated']} mis à jour, {$report['copies']} exemplaire(s) ajouté(s)";
        ActivityLogger::log('Livres importés', "{$resource->name} : {$summary}");

        return $this->toPage($resource, "Import terminé : {$summary}.");
    }

    /**
     * Champs du livre (ISBN normalise, unique dans la ressource) et codes des exemplaires a ajouter (un par ligne).
     *
     * @return array{0: array, 1: list<string>}
     */
    private function validated(Request $request, Resource $resource, ?Book $book = null): array
    {
        $data = $request->validate(Arr::except(Book::rules(), 'isbn') + [
            'isbn' => ['nullable', 'string', 'max:20'],
            'new_copies' => ['nullable', 'string', 'max:20000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:' . BookCovers::MAX_BYTES / 1024],
            'remove_cover' => ['nullable', 'boolean'],
        ]);
        if ($request->hasFile('cover') && ! BookCovers::isImage($request->file('cover'))) {
            throw ValidationException::withMessages(['cover' => 'Ce fichier n\'est pas une image (JPG, PNG, GIF ou WebP de 2 Mo au plus).']);
        }
        $isbn = null;
        if (filled($data['isbn'] ?? null)) {
            $isbn = Isbn::normalize($data['isbn']) ?? throw ValidationException::withMessages(['isbn' => 'ISBN invalide : 10 ou 13 chiffres, avec sa clé de contrôle.']);
            if (Book::where('resource_id', $resource->id)->where('isbn', $isbn)->when($book, fn ($q) => $q->whereKeyNot($book->id))->exists()) {
                throw ValidationException::withMessages(['isbn' => 'Un livre de ce catalogue a déjà cet ISBN.']);
            }
        }
        $codes = array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', (string) ($data['new_copies'] ?? ''))))));
        foreach ($codes as $code) {
            if (mb_strlen($code) > Copy::CODE_MAX) {
                throw ValidationException::withMessages(['new_copies' => 'Un code d\'exemplaire fait ' . Copy::CODE_MAX . ' caractères au plus.']);
            }
        }
        $fields = ['isbn' => $isbn, 'quantity' => $data['quantity'] ?? $book?->quantity ?? 1] + Arr::only($data, ['title', 'author', 'publisher', 'edition']);

        return [$fields, $codes];
    }

    /** Image envoyee, couverture retiree, ou recherche d'apres l'ISBN : quand il n'y en a pas encore, ou pour un autre ISBN. */
    private function saveCover(Request $request, Book $book, BookCovers $covers): void
    {
        if ($request->hasFile('cover')) {
            $covers->upload($book, $request->file('cover'));
        } elseif ($request->boolean('remove_cover')) {
            $covers->remove($book);
        } elseif (($book->cover === null && $book->cover_checked_at === null) || $book->wasChanged('isbn')) {
            $covers->fetch($book);
        }
    }

    /** @param  list<string>  $codes */
    private function addCopies(Book $book, array $codes): void
    {
        foreach ($codes as $code) {
            Copy::firstOrCreate(['book_id' => $book->id, 'code' => $code]);
        }
    }

    private function toPage(Resource $resource, string $message, array $query = []): RedirectResponse
    {
        return redirect()->route('admin.plugin.livres.index', ['ressource' => $resource->id] + $query)->with('success', $message);
    }
}
