<?php

namespace NovaPlugin\Livres\Http;

use App\Models\Resource;
use App\Models\Role;
use App\Services\ActivityLogger;
use App\Support\RequestText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use NovaPlugin\Livres\Lending;
use NovaPlugin\Livres\Models\Book;
use NovaPlugin\Livres\Models\Catalog;
use NovaPlugin\Livres\Models\Loan;
use NovaPlugin\Livres\Models\RoleLimit;

/**
 * Page Livres de l'administration, une ressource a la fois : prets et reservations en cours, nouveau pret, catalogue
 * (ajout, modification, import et export), reglages du catalogue ; limites par role pour les administrateurs.
 */
class AdminController extends Controller
{
    public const PER_PAGE = 25;

    public function index(Request $request, Lending $lending): View
    {
        $resources = Resource::orderBy('name')->get();
        $catalogs = Catalog::whereIn('resource_id', $resources->modelKeys())->get()->keyBy('resource_id');
        $resource = self::selected($request, $resources, $catalogs->where('is_active', true)->keys()->first());
        $catalog = $resource ? Catalog::for($resource) : null;
        $search = mb_substr(trim(RequestText::get($request, 'q')), 0, 100);
        $editedId = (int) RequestText::get($request, 'livre');

        return view('livres::admin', [
            'resources' => $resources,
            'catalogs' => $catalogs,
            'resource' => $resource,
            'catalog' => $catalog,
            'search' => $search,
            'loans' => $resource ? self::loans($resource) : collect(),
            'books' => $resource ? Book::where('resource_id', $resource->id)->withStock()->search($search)->orderBy('title')
                ->paginate(self::PER_PAGE)->withQueryString() : null,
            'edited' => $resource && $editedId > 0 ? Book::where('resource_id', $resource->id)->with('copies')->find($editedId) : null,
            'roles' => $request->user()->isAdmin() ? Role::orderBy('label')->get() : null,
            'limits' => RoleLimit::pluck('max_books', 'role_id'),
            'defaultLimit' => $lending->defaultLimit(),
        ]);
    }

    public function saveCatalog(Request $request, Resource $resource): RedirectResponse
    {
        $catalog = Catalog::updateOrCreate(['resource_id' => $resource->id], $request->validate(Catalog::rules()));
        ActivityLogger::log('Réglages des livres modifiés', $resource->name . ($catalog->is_active ? '' : ' (catalogue fermé)'));

        return redirect()->route('admin.plugin.livres.index', ['ressource' => $resource->id])->with('success', 'Réglages enregistrés.');
    }

    public function saveLimits(Request $request): RedirectResponse
    {
        $data = $request->validate(['limits' => ['present', 'array'], 'limits.*' => ['nullable', 'integer', 'min:0', 'max:50']]);
        foreach (Role::pluck('id') as $roleId) {
            $max = $data['limits'][$roleId] ?? null;
            $max === null ? RoleLimit::whereKey($roleId)->delete() : RoleLimit::updateOrCreate(['role_id' => $roleId], ['max_books' => $max]);
        }
        ActivityLogger::log('Limites des livres modifiées');

        return back()->with('success', 'Limites enregistrées.');
    }

    /** Ressource demandee par `?ressource=`, sinon la premiere qui a un catalogue ouvert, sinon la premiere. */
    private static function selected(Request $request, $resources, ?int $fallback): ?Resource
    {
        return $resources->find((int) RequestText::get($request, 'ressource')) ?? $resources->find($fallback) ?? $resources->first();
    }

    /** Reservations a remettre d'abord, puis retards, puis prets par date de retour. */
    private static function loans(Resource $resource)
    {
        return Loan::with('book', 'user', 'copy')->active()->whereHas('book', fn ($q) => $q->where('resource_id', $resource->id))->get()
            ->sortBy(fn (Loan $loan) => [$loan->isReserved() ? 0 : ($loan->isOverdue() ? 1 : 2), ($loan->due_on ?? $loan->pickup_until)->toDateString()])
            ->values();
    }
}
