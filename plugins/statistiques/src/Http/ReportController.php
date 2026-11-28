<?php

namespace NovaPlugin\Statistiques\Http;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use NovaPlugin\Statistiques\Models\Recipient;
use NovaPlugin\Statistiques\ReportRecipients;
use NovaPlugin\Statistiques\ScheduledReport;

/** Statistiques > Bilan par e-mail (administrateurs) : destinataires et envoi immediat. */
class ReportController extends Controller
{
    public const SEND_NOW_MAX_DAYS = 366;

    public function index()
    {
        return view('statistiques::report', [
            'accounts' => ReportRecipients::accounts(),
            'extras' => Recipient::where('mode', Recipient::EXTRA)->orderBy('email')->get(),
            'addresses' => ReportRecipients::addresses(),
        ]);
    }

    /** Choix pour chaque compte concerne : son adresse, une autre adresse, ou rien. */
    public function updateAccounts(Request $request): RedirectResponse
    {
        $ids = ReportRecipients::accounts()->map(fn (array $row) => $row['user']->id)->all();
        $data = $request->validate([
            'accounts' => 'nullable|array',
            'accounts.*.mode' => ['required', Rule::in([Recipient::ACCOUNT, Recipient::REDIRECT, Recipient::SKIP])],
            'accounts.*.email' => 'nullable|required_if:accounts.*.mode,' . Recipient::REDIRECT . '|email|max:255',
        ], [], ['accounts.*.email' => 'autre adresse']);

        foreach (array_intersect_key($data['accounts'] ?? [], array_flip($ids)) as $userId => $choice) {
            if ($choice['mode'] === Recipient::ACCOUNT) {
                Recipient::where('user_id', $userId)->delete();
                continue;
            }
            Recipient::updateOrCreate(['user_id' => $userId], [
                'mode' => $choice['mode'], 'email' => $choice['mode'] === Recipient::REDIRECT ? $choice['email'] : null,
            ]);
        }
        ActivityLogger::log('Destinataires du bilan modifiés', ReportRecipients::addresses()->count() . ' adresse(s)');

        return back()->with('success', 'Destinataires enregistrés.');
    }

    public function storeExtra(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'label' => 'nullable|string|max:100'], [], ['label' => 'nom']);
        Recipient::firstOrCreate(['mode' => Recipient::EXTRA, 'email' => mb_strtolower($data['email'])], ['label' => $data['label'] ?? null]);
        ActivityLogger::log('Adresse ajoutée au bilan', mb_strtolower($data['email']));

        return back()->with('success', 'Adresse ajoutée.');
    }

    public function destroyExtra(int $recipient): RedirectResponse
    {
        $extra = Recipient::where('mode', Recipient::EXTRA)->findOrFail($recipient);
        $extra->delete();
        ActivityLogger::log('Adresse retirée du bilan', $extra->email);

        return back()->with('success', 'Adresse retirée.');
    }

    public function sendNow(Request $request, ScheduledReport $report): RedirectResponse
    {
        $data = $request->validate(['days' => 'required|integer|min:1|max:' . self::SEND_NOW_MAX_DAYS], [], ['days' => 'nombre de jours']);
        $sent = $report->sendNow((int) $data['days']);

        return back()->with($sent > 0 ? 'success' : 'warning', $sent > 0
            ? "Bilan des {$data['days']} derniers jours envoyé à {$sent} adresse(s)."
            : "Aucun destinataire : choisissez des comptes ou ajoutez une adresse ci-dessous.");
    }
}
