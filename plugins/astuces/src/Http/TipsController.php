<?php

namespace NovaPlugin\Astuces\Http;

use App\Plugins\PluginManager;
use App\Plugins\PluginTips;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use NovaPlugin\Astuces\Models\CustomTip;
use NovaPlugin\Astuces\TipBook;
use NovaPlugin\Astuces\TipText;
use NovaPlugin\Astuces\TipTransfer;

/** Page Astuces de l'administration : astuces du site et des extensions (texte et lien a changer, a couper ou remettre) et astuces maison. */
class TipsController extends Controller
{
    public function __construct(private TipBook $book, private PluginTips $tips) {}

    public function index(PluginManager $plugins): View
    {
        $disabled = $this->book->disabledIds();
        $overrides = $this->book->overrides();
        $declared = array_map(fn (array $tip) => $tip + [
            // Les astuces sur le site lui-meme sont declarees par cette extension
            'source' => $tip['plugin'] === 'astuces' ? 'Site' : ($plugins->loaded($tip['plugin'])?->name() ?? $tip['plugin']),
            'active' => ! in_array($tip['id'], $disabled, true),
            'override' => $overrides[$tip['id']] ?? ['text' => null, 'url' => null, 'always' => false],
        ], $this->tips->all());

        return view('astuces::admin', [
            'declared' => collect($declared)->groupBy('place'),
            'custom' => CustomTip::orderBy('place')->orderBy('id')->get(),
            'places' => [PluginTips::HOME => 'Accueil', PluginTips::ADMIN => 'Tableau de bord du personnel'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tip = CustomTip::create($request->validate(CustomTip::rules()));
        ActivityLogger::log('Astuce ajoutée', Str::limit($tip->text, 80));

        return back()->with('success', 'Astuce ajoutée.');
    }

    public function update(Request $request, CustomTip $tip): RedirectResponse
    {
        $tip->update($request->validateWithBag("astuce{$tip->id}", CustomTip::rules()));
        ActivityLogger::log('Astuce modifiée', Str::limit($tip->text, 80));

        return back()->with('success', 'Astuce modifiée.');
    }

    /**
     * Change le texte ou le lien d'une astuce du site ou d'une extension (vide = celui d'origine), et la montre meme quand
     * sa condition est fausse (`always`, seulement pour une astuce qui en a une). La permission compte toujours.
     */
    public function updateDeclared(Request $request): RedirectResponse
    {
        $declared = collect($this->tips->all())->keyBy('id');
        $data = $request->validateWithBag('texte', [
            'tip' => ['required', 'string', Rule::in($declared->keys()->all())],
            'text' => ['nullable', 'string', 'max:' . PluginTips::TEXT_MAX, TipText::textRule()],
            'url' => TipText::urlRules(),
            'always' => ['boolean'],
        ]);
        $tip = $declared[$data['tip']];
        // Texte laisse tel quel (champ pre-rempli) : rien a garder, l'astuce suit le texte de son extension
        $text = ($data['text'] ?? null) === $tip['text'] ? null : ($data['text'] ?? null);
        $this->book->setOverride($tip['id'], $text, $data['url'] ?? null, $tip['conditional'] && ($data['always'] ?? false));
        $restored = ! isset($this->book->overrides()[$tip['id']]);
        ActivityLogger::log($restored ? 'Astuce remise à l\'origine' : 'Astuce modifiée', $tip['id']);

        return back()->with('success', $restored ? 'Astuce remise à l\'origine.' : 'Astuce modifiée.');
    }

    public function toggleDeclared(Request $request): RedirectResponse
    {
        $data = $request->validate(['tip' => ['required', 'string', Rule::in(array_column($this->tips->all(), 'id'))]]);
        $disable = ! in_array($data['tip'], $this->book->disabledIds(), true);
        $this->book->setDisabled($data['tip'], $disable);
        ActivityLogger::log($disable ? 'Astuce coupée' : 'Astuce remise', $data['tip']);

        return back()->with('success', $disable ? 'Astuce coupée.' : 'Astuce remise.');
    }

    public function toggleCustom(CustomTip $tip): RedirectResponse
    {
        $tip->update(['is_active' => ! $tip->is_active]);
        ActivityLogger::log($tip->is_active ? 'Astuce remise' : 'Astuce coupée', Str::limit($tip->text, 80));

        return back()->with('success', $tip->is_active ? 'Astuce remise.' : 'Astuce coupée.');
    }

    public function destroy(CustomTip $tip): RedirectResponse
    {
        $tip->delete();
        ActivityLogger::log('Astuce supprimée', Str::limit($tip->text, 80));

        return back()->with('success', 'Astuce supprimée.');
    }

    public function export(TipTransfer $transfer): Response
    {
        ActivityLogger::log('Astuces exportées');

        return response(json_encode($transfer->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->header('Content-Type', 'application/json')
            ->header('Content-Disposition', 'attachment; filename="astuces-' . now()->format('Y-m-d') . '.json"');
    }

    public function import(Request $request, TipTransfer $transfer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:200']]);
        try {
            $report = $transfer->import((string) file_get_contents($request->file('file')->getRealPath()));
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
        $summary = "{$report['added']} ajoutée(s), {$report['kept']} déjà présente(s), {$report['disabled']} coupée(s), {$report['changed']} changée(s)";
        ActivityLogger::log('Astuces importées', $summary);

        return back()->with('success', "Import terminé : {$summary}.");
    }
}
