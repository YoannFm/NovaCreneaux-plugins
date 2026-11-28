<?php

namespace NovaPlugin\Statistiques;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Periode de jours entiers, bornes comprises, de MAX_DAYS jours au plus. */
final class Period
{
    /** Trois annees scolaires : au-dela, la page deviendrait lente sans rien apprendre de plus. */
    public const MAX_DAYS = 1100;
    /** Jusqu'a cette duree la frise compte par jour, au-dela par semaine. */
    public const DAILY_TIMELINE_MAX_DAYS = 62;

    private function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    /** Bornes dans n'importe quel ordre ; une periode trop longue est raccourcie par le debut. */
    public static function between(CarbonInterface|string $from, CarbonInterface|string $to): self
    {
        $from = CarbonImmutable::parse($from)->startOfDay();
        $to = CarbonImmutable::parse($to)->startOfDay();
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) >= self::MAX_DAYS) {
            $from = $to->subDays(self::MAX_DAYS - 1);
        }

        return new self($from, $to);
    }

    /** Les $days derniers jours, aujourd'hui compris. */
    public static function lastDays(int $days): self
    {
        return self::between(CarbonImmutable::today()->subDays($days - 1), CarbonImmutable::today());
    }

    /** Depuis la rentree (1er septembre de l'annee scolaire en cours) jusqu'a aujourd'hui. */
    public static function sinceSchoolYear(): self
    {
        $today = CarbonImmutable::today();
        $year = $today->month >= 9 ? $today->year : $today->year - 1;

        return self::between(CarbonImmutable::create($year, 9, 1), $today);
    }

    /** Meme duree, decalee de $days jours (negatif : dans le passe). */
    public function shift(int $days): self
    {
        return new self($this->from->addDays($days), $this->to->addDays($days));
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    public function isDaily(): bool
    {
        return $this->days() <= self::DAILY_TIMELINE_MAX_DAYS;
    }

    public function label(): string
    {
        return 'du ' . $this->from->format('d/m/Y') . ' au ' . $this->to->format('d/m/Y');
    }

    /** @return array{from: string, to: string} pour une adresse */
    public function query(): array
    {
        return ['from' => $this->from->toDateString(), 'to' => $this->to->toDateString()];
    }
}
