<?php

namespace NovaPlugin\Statistiques\Http;

use App\Http\Controllers\Controller;
use App\Models\Resource;
use App\Plugins\PluginSettings;
use App\Services\ActivityLogger;
use App\Support\CsvCell;
use App\Support\Customization;
use App\Support\QueryFilters;
use Illuminate\Http\Request;
use NovaPlugin\Statistiques\Period;
use NovaPlugin\Statistiques\ReportRecipients;
use NovaPlugin\Statistiques\StatisticsReport;
use NovaPlugin\Statistiques\StatistiquesProvider;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatisticsController extends Controller
{
    public function __construct(private PluginSettings $settings) {}

    public function index(Request $request)
    {
        [$report, $resource] = $this->report($request);

        return view('statistiques::index', [
            'report' => $report,
            'resource' => $resource,
            'resources' => Resource::withTrashed()->orderBy('name')->get(['id', 'name', 'deleted_at']),
            'shortcuts' => [
                '7 derniers jours' => Period::lastDays(7),
                '30 derniers jours' => Period::lastDays(30),
                'Depuis la rentrée' => Period::sinceSchoolYear(),
            ],
            'groupLabel' => Customization::get('group_label'),
            // Destinataires et envoi immediat : l'administrateur seul decide ou partent les donnees
            'bilan' => $request->user()->isAdmin() ? ReportRecipients::overview() : null,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$report, $resource] = $this->report($request);
        $scope = $report->period->label() . ($resource ? ", {$resource->name}" : '');
        ActivityLogger::log('Statistiques exportées', $scope);

        $sections = [
            'Ressource' => $report->byResource,
            'Jour de la semaine' => $report->byWeekday,
            'Heure de début' => $report->byHour,
            Customization::get('group_label') => $report->byClass ?? [],
            $report->period->isDaily() ? 'Jour' : 'Semaine' => $report->timeline,
        ];

        return response()->streamDownload(function () use ($report, $sections) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel lit l'UTF-8 avec cette marque
            fputcsv($out, ['Catégorie', 'Valeur', 'Réservations'], ';');
            fputcsv($out, ['Total', $report->period->label(), $report->total], ';');
            fputcsv($out, ['Annulations', 'Toutes', $report->cancellations], ';');
            foreach ($sections as $section => $counts) {
                foreach ($counts as $label => $count) {
                    fputcsv($out, [CsvCell::safe($section), CsvCell::safe((string) $label), $count], ';');
                }
            }
            fclose($out);
        }, "statistiques_{$report->period->from->toDateString()}_{$report->period->to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Periode et ressource lues dans l'adresse : un filtre invalide est ignore (avertissement), jamais d'erreur. */
    private function report(Request $request): array
    {
        $filters = QueryFilters::valid($request, ['from' => 'date_format:Y-m-d', 'to' => 'date_format:Y-m-d', 'resource' => 'integer|min:1']);
        $default = Period::lastDays($this->setting('periode_jours'));
        $period = Period::between($filters['from'] ?? $default->from, $filters['to'] ?? $default->to);
        $resource = isset($filters['resource']) ? Resource::withTrashed()->find((int) $filters['resource']) : null;

        return [StatisticsReport::for($period, $resource?->id, $this->setting('afficher_classes')), $resource];
    }

    private function setting(string $key): mixed
    {
        return $this->settings->get(StatistiquesProvider::ID, $key);
    }
}
