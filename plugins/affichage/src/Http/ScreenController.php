<?php

namespace NovaPlugin\Affichage\Http;

use App\Http\Controllers\Controller;
use App\Plugins\PluginSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use NovaPlugin\Affichage\AffichageProvider;
use NovaPlugin\Affichage\ScreenToken;
use NovaPlugin\Affichage\TodayBoard;

class ScreenController extends Controller
{
    public function __construct(private ScreenToken $token) {}

    /** Administration : l'adresse a ouvrir sur l'ecran, et son renouvellement. */
    public function admin()
    {
        return view('affichage::admin', ['url' => route('plugin.affichage.screen', $this->token->current())]);
    }

    public function renew(): RedirectResponse
    {
        $this->token->renew();

        return redirect()->route('admin.plugin.affichage.index')
            ->with('success', "Nouvelle adresse créée : l'ancienne ne fonctionne plus. Ouvrez la nouvelle sur l'écran.");
    }

    /** Page publique de l'ecran, seulement avec le bon jeton (sinon 404, comme une adresse qui n'existe pas). */
    public function show(string $token, TodayBoard $board, PluginSettings $settings)
    {
        abort_unless($this->token->matches($token), 404);
        $now = CarbonImmutable::now();

        return response()->view('affichage::screen', [
            'now' => $now,
            'rows' => $board->rows($now),
            'dark' => $settings->get(AffichageProvider::ID, 'theme') === 'sombre',
            'refresh' => $settings->get(AffichageProvider::ID, 'actualisation'),
        ])->header('X-Robots-Tag', 'noindex');
    }
}
