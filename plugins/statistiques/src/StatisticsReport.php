<?php

namespace NovaPlugin\Statistiques;

use App\Events\ReservationCancelled;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use NovaPlugin\Statistiques\Models\Cancellation;

/** Chiffres d'une periode (et d'une ressource), calcules une fois pour la page et l'export. */
final class StatisticsReport
{
    public const WEEKDAYS = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
    public const NO_CLASS = 'Non renseignée';

    /**
     * @param  array<string, int>  $byResource  du plus au moins reserve
     * @param  array<string, int>  $byWeekday  les sept jours, du lundi au dimanche
     * @param  array<string, int>  $byHour  heure de debut du creneau, dans l'ordre
     * @param  ?array<string, int>  $byClass  null si le reglage les masque
     * @param  array<string, int>  $timeline  par jour ou par semaine selon la duree
     * @param  array<string, int>  $cancellationsBy  'user' et 'admin'
     */
    private function __construct(
        public readonly Period $period,
        public readonly int $total,
        public readonly int $people,
        public readonly int $cancellations,
        public readonly array $cancellationsBy,
        public readonly array $byResource,
        public readonly array $byWeekday,
        public readonly array $byHour,
        public readonly ?array $byClass,
        public readonly array $timeline,
    ) {}

    public static function for(Period $period, ?int $resourceId, bool $withClasses): self
    {
        $rows = ReservationRows::in($period, $resourceId);
        $cancellations = Cancellation::query()
            ->whereDate('reservation_date', '>=', $period->from->toDateString())
            ->whereDate('reservation_date', '<=', $period->to->toDateString())
            ->when($resourceId !== null, fn ($query) => $query->where('resource_id', $resourceId))
            ->pluck('cancelled_by');

        return new self(
            period: $period,
            total: $rows->count(),
            people: $rows->pluck('user_id')->unique()->count(),
            cancellations: $cancellations->count(),
            cancellationsBy: [
                ReservationCancelled::BY_USER => $cancellations->filter(fn ($by) => $by === ReservationCancelled::BY_USER)->count(),
                ReservationCancelled::BY_ADMIN => $cancellations->filter(fn ($by) => $by === ReservationCancelled::BY_ADMIN)->count(),
            ],
            byResource: self::counted($rows, fn ($row) => $row->resource),
            byWeekday: self::weekdays($rows),
            byHour: self::hours($rows),
            byClass: $withClasses ? self::counted($rows, fn ($row) => trim((string) $row->classe) !== '' ? $row->classe : self::NO_CLASS) : null,
            timeline: self::timeline($rows, $period),
        );
    }

    /** Jour le plus charge de la frise (jour ou semaine), ou null sans reservation. @return ?array{label: string, count: int} */
    public function peak(): ?array
    {
        if ($this->total === 0) {
            return null;
        }
        $label = array_search(max($this->timeline), $this->timeline, true);

        return ['label' => $label, 'count' => $this->timeline[$label]];
    }

    /** @return array<string, int> */
    private static function counted(Collection $rows, callable $key): array
    {
        return $rows->countBy($key)->sortDesc()->all();
    }

    /** @return array<string, int> */
    private static function weekdays(Collection $rows): array
    {
        $counts = $rows->countBy(fn ($row) => CarbonImmutable::parse($row->day)->dayOfWeekIso);
        $days = [];
        foreach (self::WEEKDAYS as $number => $name) {
            $days[$name] = $counts[$number] ?? 0;
        }

        return $days;
    }

    /** @return array<string, int> */
    private static function hours(Collection $rows): array
    {
        return $rows->countBy(fn ($row) => substr((string) $row->start_time, 0, 2))->sortKeys()
            ->mapWithKeys(fn (int $count, string $hour) => ["{$hour} h" => $count])->all();
    }

    /** Chaque jour (ou chaque semaine) de la periode, meme sans reservation. @return array<string, int> */
    private static function timeline(Collection $rows, Period $period): array
    {
        $daily = $period->isDaily();
        $bucket = fn (CarbonImmutable $day) => $daily ? $day->format('d/m') : 'Sem. du ' . $day->startOfWeek()->format('d/m');
        $counts = $rows->countBy(fn ($row) => $bucket(CarbonImmutable::parse($row->day)));

        $timeline = [];
        for ($day = $period->from; $day->lessThanOrEqualTo($period->to); $day = $day->addDay()) {
            $timeline[$bucket($day)] = $counts[$bucket($day)] ?? 0;
        }

        return $timeline;
    }
}
