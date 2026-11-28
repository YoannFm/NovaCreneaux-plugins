<?php

namespace NovaPlugin\Presences;

use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use NovaPlugin\Presences\Models\Mark;

/**
 * Lignes de l'appel d'une periode, communes aux exports JSON, CSV et PDF : une par reservation, classees par jour,
 * ressource, horaire puis nom. Une reservation pas encore pointee figure aussi (« Non pointé »).
 */
final class AttendanceExport
{
    public const FORMATS = ['pdf' => 'PDF', 'csv' => 'CSV (tableur)', 'json' => 'JSON'];
    public const LAYOUTS = [
        'list' => 'Une seule liste',
        'slots' => 'Un bloc par créneau',
        'pages' => 'Une page par créneau',
        'days' => 'Un jour par page',
    ];
    /** Une annee scolaire et un peu plus : au-dela, le fichier ne servirait a rien. */
    public const MAX_DAYS = 400;
    /** Au-dela, le PDF demanderait trop de memoire au serveur (environ 180 Mo pour 1000 lignes) : CSV ou periode plus courte. */
    public const MAX_PDF_ROWS = 1500;

    /** @param  Collection<int, array>  $rows */
    private function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to, public readonly Collection $rows) {}

    public static function between(CarbonImmutable $from, CarbonImmutable $to): self
    {
        $reservations = Reservation::with('slot.resource', 'user')
            ->whereDate('reservation_date', '>=', $from->toDateString())->whereDate('reservation_date', '<=', $to->toDateString())
            ->get()->filter(fn (Reservation $r) => $r->user !== null);
        $marks = Mark::whereIn('reservation_id', $reservations->modelKeys())->get()->keyBy('reservation_id');

        $rows = $reservations->map(fn (Reservation $r) => [
            'date' => $r->reservation_date->toDateString(),
            'resource' => $r->slot->resource->name,
            'slot' => $r->slot->name,
            'slot_id' => $r->slot_id,
            'start' => substr($r->slot->start_time, 0, 5),
            'end' => substr($r->slot->end_time, 0, 5),
            'name' => $r->user->name,
            'group' => (string) $r->user->classe,
            'status' => $marks[$r->id]->status ?? null,
            'status_label' => Mark::LABELS[$marks[$r->id]->status ?? ''] ?? Mark::UNMARKED_LABEL,
            'note' => (string) ($marks[$r->id]->note ?? ''),
        ])->sortBy([['date', 'asc'], ['resource', 'asc'], ['start', 'asc'], ['name', 'asc']])->values();

        return new self($from, $to, $rows);
    }

    /** Export fait de lignes deja pretes (exemples de l'editeur de modeles). */
    public static function fromRows(CarbonImmutable $from, CarbonImmutable $to, Collection $rows): self
    {
        return new self($from, $to, $rows);
    }

    public function label(): string
    {
        return $this->from->equalTo($this->to) ? ucfirst($this->from->isoFormat('dddd D MMMM YYYY'))
            : 'Du ' . $this->from->format('d/m/Y') . ' au ' . $this->to->format('d/m/Y');
    }

    public function filename(string $extension): string
    {
        $period = $this->from->equalTo($this->to) ? $this->from->toDateString() : "{$this->from->toDateString()}_{$this->to->toDateString()}";

        return "appel_{$period}.{$extension}";
    }

    /** @return Collection<string, Collection<int, Collection<int, array>>> jour => creneaux du jour => lignes */
    public function byDayAndSlot(): Collection
    {
        return $this->rows->groupBy('date')->map(fn (Collection $day) => $day->groupBy('slot_id')->values());
    }
}
