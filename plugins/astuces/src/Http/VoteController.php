<?php

namespace NovaPlugin\Astuces\Http;

use App\Plugins\TipVotes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Vote d'un compte sur une astuce (pouce en haut ou en bas) sous le bloc « Le saviez-vous ? ».
 *
 * Le magasin et l'autorisation sont ceux du site (App\Plugins\TipVotes) : on ne vote que sur une astuce declaree que
 * l'on peut voir. Cliquer de nouveau le pouce deja choisi retire le vote. Avec JavaScript, la page n'est pas rechargee
 * (reponse JSON) ; sans JavaScript, le formulaire revient a la page avec les totaux a jour.
 */
class VoteController extends Controller
{
    public function store(Request $request, TipVotes $votes): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string'],
            'value' => ['required', 'integer', 'in:1,-1'],
        ]);
        $user = $request->user();
        $key = $data['key'];
        $value = (int) $data['value'];

        // Le meme pouce de nouveau retire le vote ; sinon on enregistre (une astuce non visible est refusee en silence)
        if (($votes->userVotes($user, [$key])[$key] ?? 0) === $value) {
            $votes->clear($user, $key);
        } else {
            $votes->record($user, $key, $value);
        }

        if ($request->wantsJson() || $request->ajax()) {
            $counts = $votes->counts([$key])[$key];

            return response()->json([
                'up' => $counts['up'],
                'down' => $counts['down'],
                'mine' => $votes->userVotes($user, [$key])[$key] ?? 0,
            ]);
        }

        return back();
    }
}
