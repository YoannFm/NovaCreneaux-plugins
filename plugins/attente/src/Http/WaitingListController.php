<?php

namespace NovaPlugin\Attente\Http;

use App\Http\Controllers\Controller;
use App\Models\Slot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use NovaPlugin\Attente\Models\Entry;
use NovaPlugin\Attente\WaitingList;

/** Page « Liste d'attente » du compte connecte : ses inscriptions et les creneaux complets ou il peut attendre. */
class WaitingListController extends Controller
{
    public function __construct(private WaitingList $list) {}

    public function index(Request $request)
    {
        $user = $request->user();

        return view('attente::index', [
            'entries' => Entry::with('slot.resource')->where('user_id', $user->id)->whereDate('reservation_date', '>=', today()->toDateString())
                ->orderBy('reservation_date')->get(),
            'full' => $this->list->fullSlotsFor($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slot_id' => ['required', 'integer', Slot::existsRule()],
            'date' => 'required|date_format:Y-m-d',
        ]);
        $error = $this->list->join($request->user(), Slot::with('resource')->findOrFail($data['slot_id']), $data['date']);

        return redirect()->route('plugin.attente.index')->with($error ? 'error' : 'success', $error ?? "Inscription en liste d'attente enregistrée.");
    }

    public function destroy(Request $request, int $entry): RedirectResponse
    {
        // Jamais l'inscription d'un autre compte
        Entry::where('user_id', $request->user()->id)->findOrFail($entry)->delete();

        return redirect()->route('plugin.attente.index')->with('success', "Vous avez quitté la liste d'attente.");
    }
}
