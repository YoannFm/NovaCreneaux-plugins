<?php

namespace NovaPlugin\Statistiques;

use App\Plugins\PluginSettings;
use Carbon\CarbonImmutable;

/**
 * Calendrier du bilan par e-mail (reglages de l'extension) : quand il part et quelle periode il couvre.
 * Chaque semaine : le jour choisi a l'heure choisie. Chaque mois : le premier de ces jours du mois.
 */
final class ReportSchedule
{
    public function __construct(
        public readonly bool $monthly,
        public readonly int $weekday,
        public readonly int $hour,
        public readonly bool $rolling,
    ) {}

    public static function fromSettings(PluginSettings $settings): self
    {
        $get = fn (string $key) => $settings->get(StatistiquesProvider::ID, $key);

        return new self($get('bilan_frequence') === 'mois', (int) $get('bilan_jour'), $get('bilan_heure'), $get('bilan_periode') === 'glissante');
    }

    /** Dernier envoi prevu au plus tard a $now. */
    public function lastOccurrence(CarbonImmutable $now): CarbonImmutable
    {
        if ($this->monthly) {
            $occurrence = $this->firstWeekdayOf($now->startOfMonth());

            return $occurrence->lessThanOrEqualTo($now) ? $occurrence : $this->firstWeekdayOf($now->startOfMonth()->subMonthNoOverflow());
        }
        $occurrence = $now->startOfDay()->subDays(($now->dayOfWeekIso - $this->weekday + 7) % 7)->setTime($this->hour, 0);

        return $occurrence->lessThanOrEqualTo($now) ? $occurrence : $occurrence->subWeek();
    }

    /** Periode couverte par l'envoi de ce moment : avant le jour d'envoi, jamais ce jour-la. */
    public function period(CarbonImmutable $occurrence): Period
    {
        $day = $occurrence->startOfDay();
        if ($this->rolling) {
            return Period::between($day->subDays($this->monthly ? 30 : 7), $day->subDay());
        }
        if ($this->monthly) {
            $month = $day->startOfMonth()->subMonthNoOverflow();

            return Period::between($month, $month->endOfMonth());
        }
        $monday = $day->startOfWeek()->subWeek();

        return Period::between($monday, $monday->addDays(6));
    }

    private function firstWeekdayOf(CarbonImmutable $monthStart): CarbonImmutable
    {
        return $monthStart->addDays(($this->weekday - $monthStart->dayOfWeekIso + 7) % 7)->setTime($this->hour, 0);
    }
}
