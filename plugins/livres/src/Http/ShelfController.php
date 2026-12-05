<?php

namespace NovaPlugin\Livres\Http;

use App\Support\RequestText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use NovaPlugin\Livres\BookCovers;
use NovaPlugin\Livres\BookSearch;
use NovaPlugin\Livres\Lending;
use NovaPlugin\Livres\LendingRefused;
use NovaPlugin\Livres\Models\Book;
use NovaPlugin\Livres\Models\Catalog;
use NovaPlugin\Livres\Models\Loan;

/** Page Livres de chaque compte : ses livres en cours, puis les catalogues ouverts (recherche et reservation en ligne). */
class ShelfController extends Controller
{
    public const PER_PAGE = 20;

    public function __construct(private Lending $lending) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $resources = Catalog::activeResources();
        $resource = $resources->find((int) RequestText::get($request, 'ressource')) ?? $resources->first();
        $catalog = $resource ? Catalog::for($resource) : null;
        $search = mb_substr(trim(RequestText::get($request, 'q')), 0, 100);
        $books = $resource ? Book::where('resource_id', $resource->id)->withStock()->search($search)->orderBy('title')
            ->paginate(self::PER_PAGE)->withQueryString() : null;
        $accountRefusal = $catalog ? $this->lending->accountRefusal($user, $catalog) : null;
        $held = $this->lending->heldBookIds($user);

        return view('livres::shelf', [
            'loans' => Loan::with('book.resource', 'copy')->where('user_id', $user->id)->active()->orderBy('id')->get(),
            'resources' => $resources,
            'resource' => $resource,
            'catalog' => $catalog,
            'search' => $search,
            'books' => $books,
            'accountRefusal' => $accountRefusal,
            'held' => $held,
            // Livres de la page que ce compte peut reserver maintenant (bouton Reserver)
            'reservable' => $books && $accountRefusal === null ? $books->getCollection()
                ->filter(fn (Book $book) => $this->lending->bookRefusal($book, $catalog, $held) === null)->modelKeys() : [],
            'limit' => $this->lending->limitFor($user),
        ]);
    }

    /** Couverture d'un livre ; le nom change avec le fichier : cache d'un an. */
    public function cover(string $address, BookCovers $covers): BinaryFileResponse
    {
        $path = $covers->find($address);
        abort_if($path === null, 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=31536000, immutable', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function search(Request $request): JsonResponse
    {
        $resource = Catalog::activeResources()->find((int) RequestText::get($request, 'ressource'));

        return response()->json($resource ? BookSearch::suggestions(Catalog::for($resource), RequestText::get($request, 'q')) : []);
    }

    public function reserve(Request $request, Book $book): RedirectResponse
    {
        try {
            $loan = $this->lending->reserve($request->user(), $book);
        } catch (LendingRefused $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "« {$book->title} » est réservé : venez le chercher avant le "
            . $loan->pickup_until->isoFormat('dddd D MMMM') . '.');
    }

    public function cancel(Request $request, Loan $loan): RedirectResponse
    {
        // Jamais la reservation d'un autre compte
        abort_unless($loan->user_id === $request->user()->id, 404);
        try {
            $this->lending->cancel($loan);
        } catch (LendingRefused $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Réservation annulée.');
    }
}
