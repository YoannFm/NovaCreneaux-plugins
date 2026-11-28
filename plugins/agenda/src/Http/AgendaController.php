<?php

namespace NovaPlugin\Agenda\Http;

use App\Http\Controllers\Controller;
use App\Plugins\PluginSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use NovaPlugin\Agenda\AgendaProvider;
use NovaPlugin\Agenda\IcsCalendar;
use NovaPlugin\Agenda\Models\Feed;

class AgendaController extends Controller
{
    /** Page « Mon agenda » : l'adresse personnelle et comment l'ajouter. */
    public function index(Request $request)
    {
        $url = route('plugin.agenda.feed', Feed::for($request->user())->token);

        return view('agenda::index', ['url' => $url, 'webcal' => preg_replace('#^https?://#', 'webcal://', $url)]);
    }

    public function renew(Request $request): RedirectResponse
    {
        Feed::for($request->user(), renew: true);

        return redirect()->route('plugin.agenda.index')
            ->with('success', "Nouvelle adresse créée : l'ancienne ne fonctionne plus. Ajoutez la nouvelle à votre agenda.");
    }

    /** Flux iCalendar : les reservations du compte, depuis quelques jours (reglage) jusqu'a la derniere a venir. */
    public function feed(string $token, PluginSettings $settings): Response
    {
        $feed = Feed::findByToken($token);
        abort_if($feed === null || ! $feed->user?->is_active, 404);

        $since = today()->subDays($settings->get(AgendaProvider::ID, 'jours_passes'))->toDateString();
        $reservations = $feed->user->reservations()->with('slot.resource')
            ->whereDate('reservation_date', '>=', $since)->orderBy('reservation_date')->get();
        $name = setting('app_name', 'NovaCreneaux') . ' - mes réservations';

        return response(IcsCalendar::render($name, $reservations, (string) parse_url(url('/'), PHP_URL_HOST)), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="reservations.ics"',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
