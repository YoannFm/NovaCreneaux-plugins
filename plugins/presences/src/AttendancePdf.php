<?php

namespace NovaPlugin\Presences;

use App\Documents\DocumentData;
use App\Documents\DocumentStyle;
use App\Documents\DocumentType;
use App\Documents\MailFrame as F;
use App\Support\Customization;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * PDF de l'appel : un modele par mise en page (AttendanceExport::LAYOUTS), personnalisable dans Admin > Modeles
 * (documents `presences.appel_{mise en page}`). Les lignes viennent d'AttendanceExport.
 */
final class AttendancePdf
{
    private const DATASET = 'appel';
    private const STATUS_COLORS = ['present' => '#15803d', 'absent' => '#b91c1c', 'excused' => '#1d4ed8'];
    private const DESCRIPTIONS = [
        'list' => 'Export PDF de l\'appel : une seule liste.',
        'slots' => 'Export PDF de l\'appel : un bloc par créneau.',
        'pages' => 'Export PDF de l\'appel : une page par créneau.',
        'days' => 'Export PDF de l\'appel : un jour par page.',
    ];
    private const COLUMNS = [
        'list' => ['date', 'creneau', 'nom', 'classe', 'presence', 'remarque'],
        'slots' => ['nom', 'classe', 'presence', 'remarque'],
        'pages' => ['nom', 'classe', 'presence', 'remarque'],
        'days' => ['nom', 'classe', 'presence', 'remarque'],
    ];

    /** @return list<array> arguments de PluginProvider::document(), un par mise en page */
    public static function documents(): array
    {
        $documents = [];
        foreach (AttendanceExport::LAYOUTS as $layout => $label) {
            $documents[] = [
                'name' => "appel_{$layout}",
                'kind' => DocumentType::PDF,
                'label' => 'Appel : ' . mb_strtolower($label),
                'description' => self::DESCRIPTIONS[$layout],
                'variables' => ['periode' => ['Jour ou période', 'Lundi 30 novembre 2026'], 'nombre' => ['Nombre de réservations', '5 réservations']],
                'datasets' => fn () => [self::DATASET => ['label' => 'Appel', 'kind' => 'table', 'columns' => [
                    'date' => 'Date', 'creneau' => 'Créneau', 'horaire' => 'Horaire', 'nom' => 'Nom', 'classe' => Customization::get('group_label'),
                    'presence' => 'Présence', 'remarque' => 'Remarque',
                ]]],
                'defaultDesign' => fn () => self::design(self::COLUMNS[$layout]),
                'sample' => fn () => self::sample($layout),
            ];
        }

        return $documents;
    }

    public static function key(string $layout): string
    {
        return "presences.appel_{$layout}";
    }

    public static function data(AttendanceExport $export, string $layout): DocumentData
    {
        $count = $export->rows->count();

        return new DocumentData([
            'periode' => $export->label(),
            'nombre' => $count === 0 ? 'Aucune réservation' : $count . ' réservation' . ($count > 1 ? 's' : ''),
        ], [self::DATASET => ['groups' => self::groups($export, $layout)]]);
    }

    private static function groups(AttendanceExport $export, string $layout): array
    {
        $row = fn (array $r) => [
            'date' => CarbonImmutable::parse($r['date'])->format('d/m/Y'), 'creneau' => "{$r['resource']} - {$r['slot']}", 'horaire' => "{$r['start']} - {$r['end']}",
            'nom' => $r['name'], 'classe' => $r['group'] ?: '-', 'presence' => $r['status_label'], 'remarque' => $r['note'],
            '_colors' => ['presence' => self::STATUS_COLORS[$r['status']] ?? '#6b7280'],
        ];
        if ($layout === 'list') {
            return $export->rows->isEmpty() ? [] : [['title' => null, 'subtitle' => null, 'rows' => $export->rows->map($row)->all()]];
        }

        $groups = [];
        foreach ($export->byDayAndSlot() as $date => $slots) {
            $day = ucfirst(CarbonImmutable::parse($date)->isoFormat('dddd D MMMM YYYY'));
            foreach ($slots as $position => $rows) {
                /** @var Collection $rows */
                $first = $rows->first();
                $groups[] = [
                    'title' => ($layout === 'days' ? "{$day} - " : '') . "{$first['resource']} - {$first['slot']}",
                    'subtitle' => ($layout === 'days' ? '' : "{$day}, ") . "{$first['start']} - {$first['end']}, {$rows->count()} réservation(s)",
                    'rows' => $rows->map($row)->all(),
                    // Une page par creneau, ou une page par jour (au premier creneau du jour)
                    'page_break' => $layout === 'pages' || ($layout === 'days' && $position === 0),
                ];
            }
        }

        return $groups;
    }

    private static function design(array $columns): array
    {
        return [
            'style' => DocumentStyle::PDF_DEFAULTS,
            'blocks' => [
                F::block('heading', ['html' => 'Appel', 'margin_bottom' => 2]),
                F::block('text', ['html' => '{{ site }} · {{ periode }} · {{ nombre }}', 'color' => '#6b7280', 'font_size' => 12, 'margin_bottom' => 16]),
                F::block('table', ['dataset' => self::DATASET, 'columns' => $columns, 'line_color' => '#d1d5db', 'cell_padding' => 6]),
            ],
        ];
    }

    private static function sample(string $layout): DocumentData
    {
        $statuses = [['present', 'Présent', ''], ['absent', 'Absent', 'Prévenu par sa famille'], [null, 'Non pointé', '']];
        $people = ['Léa Dubois' => '2nde A', 'Noah Martin' => '1re G1', 'Inès Petit' => 'Tle G2'];
        $rows = [];
        $i = 0;
        foreach (['2026-11-30', '2026-12-01'] as $date) {
            foreach ($people as $name => $group) {
                [$status, $label, $note] = $statuses[$i++ % 3];
                $rows[] = ['date' => $date, 'resource' => 'CDI', 'slot' => 'Midi', 'slot_id' => $date, 'start' => '12:00', 'end' => '13:00',
                    'name' => $name, 'group' => $group, 'status' => $status, 'status_label' => $label, 'note' => $note];
            }
        }
        $export = AttendanceExport::fromRows(CarbonImmutable::parse('2026-11-30'), CarbonImmutable::parse('2026-12-01'), collect($rows));

        return self::data($export, $layout);
    }
}
