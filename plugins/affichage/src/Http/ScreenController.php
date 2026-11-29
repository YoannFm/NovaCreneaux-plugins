<?php

namespace NovaPlugin\Affichage\Http;

use App\Http\Controllers\Controller;
use App\Plugins\PluginSettings;
use Illuminate\Http\RedirectResponse;
use NovaPlugin\Affichage\AffichageProvider;
use NovaPlugin\Affichage\ScreenToken;
use NovaPlugin\Affichage\ScreenPage;

class ScreenController extends Controller
{
    public function __construct(private ScreenToken $token) {}

    /** Administration : l'adresse a ouvrir sur l'ecran, et son renouvellement. */
    public function admin()
    {
        return view('affichage::admin', [
            'url' => route('plugin.affichage.screen', $this->token->current()),
            // La presentation se construit dans l'editeur des modeles, reserve aux administrateurs
            'editUrl' => request()->user()->isAdmin() ? route('admin.documents.edit', 'affichage.ecran') : null,
        ]);
    }

    public function renew(): RedirectResponse
    {
        $this->token->renew();

        return redirect()->route('admin.plugin.affichage.index')
            ->with('success', "Nouvelle adresse créée : l'ancienne ne fonctionne plus. Ouvrez la nouvelle sur l'écran.");
    }

    /** Page publique de l'ecran, seulement avec le bon jeton (sinon 404, comme une adresse qui n'existe pas). */
    public function show(string $token, PluginSettings $settings)
    {
        abort_unless($this->token->matches($token), 404);

        return response()->view('affichage::screen', ScreenPage::viewData((int) $settings->get(AffichageProvider::ID, 'actualisation')))
            ->header('X-Robots-Tag', 'noindex');
    }
}
