<?php

namespace NovaPlugin\Presences\Http;

use App\Documents\DocumentPdf;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Support\CsvCell;
use App\Support\Customization;
use App\Support\QueryFilters;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use NovaPlugin\Presences\AttendanceExport;
use NovaPlugin\Presences\AttendancePdf;
use Symfony\Component\HttpFoundation\Response;

/** Export de l'appel d'un jour ou d'une periode : JSON, CSV, ou PDF dans une des mises en page. */
class ExportController extends Controller
{
    public function __invoke(Request $request, DocumentPdf $pdf): Response
    {
        // Filtres d'adresse : une valeur invalide prend la valeur par defaut (QueryFilters), jamais d'erreur
        $filters = QueryFilters::valid($request, [
            'from' => 'date_format:Y-m-d|before_or_equal:today',
            'to' => 'date_format:Y-m-d|before_or_equal:today',
            'format' => 'in:' . implode(',', array_keys(AttendanceExport::FORMATS)),
            'layout' => 'in:' . implode(',', array_keys(AttendanceExport::LAYOUTS)),
        ]);
        [$from, $to] = $this->period($filters);
        $export = AttendanceExport::between($from, $to);
        $format = $filters['format'] ?? 'pdf';
        $layout = $filters['layout'] ?? 'list';
        if ($format === 'pdf' && $export->rows->count() > AttendanceExport::MAX_PDF_ROWS) {
            return redirect()->route('admin.plugin.presences.index')->with('error', "Cette période compte {$export->rows->count()} lignes : "
                . 'un PDF en accepte ' . AttendanceExport::MAX_PDF_ROWS . ' au plus. Choisissez une période plus courte, ou le format CSV.');
        }
        ActivityLogger::log('Appel exporté', "{$export->label()}, " . AttendanceExport::FORMATS[$format]);

        return match ($format) {
            'json' => $this->json($export),
            'csv' => $this->csv($export),
            'pdf' => $pdf->download(AttendancePdf::key($layout), AttendancePdf::data($export, $layout), $export->filename('pdf')),
        };
    }

    /** Du jour seul par defaut ; bornes remises dans l'ordre et periode limitee a MAX_DAYS. @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function period(array $filters): array
    {
        $from = CarbonImmutable::parse($filters['from'] ?? $filters['to'] ?? today());
        $to = CarbonImmutable::parse($filters['to'] ?? $from);
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->max($to->subDays(AttendanceExport::MAX_DAYS - 1)), $to];
    }

    private function json(AttendanceExport $export): Response
    {
        $rows = $export->rows->map(fn (array $row) => [
            'date' => $row['date'], 'ressource' => $row['resource'], 'creneau' => $row['slot'], 'debut' => $row['start'], 'fin' => $row['end'],
            'nom' => $row['name'], 'classe' => $row['group'], 'statut' => $row['status'], 'statut_libelle' => $row['status_label'], 'remarque' => $row['note'],
        ]);
        $body = ['du' => $export->from->toDateString(), 'au' => $export->to->toDateString(), 'genere_le' => now()->toIso8601String(), 'lignes' => $rows];

        return response()->json($body, 200, ['Content-Disposition' => 'attachment; filename="' . $export->filename('json') . '"'],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function csv(AttendanceExport $export): Response
    {
        return response()->streamDownload(function () use ($export) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel lit l'UTF-8 avec cette marque
            fputcsv($out, ['Date', 'Ressource', 'Créneau', 'Début', 'Fin', 'Nom', Customization::get('group_label'), 'Présence', 'Remarque'], ';');
            foreach ($export->rows as $row) {
                fputcsv($out, [
                    CarbonImmutable::parse($row['date'])->format('d/m/Y'), CsvCell::safe($row['resource']), CsvCell::safe($row['slot']), $row['start'], $row['end'],
                    CsvCell::safe($row['name']), CsvCell::safe($row['group']), $row['status_label'], CsvCell::safe($row['note']),
                ], ';');
            }
            fclose($out);
        }, $export->filename('csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
