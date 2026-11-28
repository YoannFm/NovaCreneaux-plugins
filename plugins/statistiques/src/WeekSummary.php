<?php

namespace NovaPlugin\Statistiques;

use Carbon\CarbonImmutable;

/** Bloc du tableau de bord : la semaine en cours (du lundi a aujourd'hui) comparee aux memes jours de la semaine passee. */
final class WeekSummary
{
    private function __construct(
        public readonly int $thisWeek,
        public readonly int $lastWeek,
        public readonly ?string $topResource,
        public readonly int $topCount,
    ) {}

    public static function current(): self
    {
        $today = CarbonImmutable::today();
        $week = Period::between($today->startOfWeek(), $today);
        $rows = ReservationRows::in($week);
        $top = $rows->countBy('resource')->sortDesc();

        return new self($rows->count(), ReservationRows::in($week->shift(-7))->count(), $top->keys()->first(), (int) $top->first());
    }

    /** Evolution en pourcentage, ou null si la semaine passee n'a rien a comparer. */
    public function trend(): ?int
    {
        return $this->lastWeek === 0 ? null : (int) round(($this->thisWeek - $this->lastWeek) * 100 / $this->lastWeek);
    }
}
