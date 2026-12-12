<?php

namespace NovaPlugin\Statistiques;

use App\Models\Resource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Habitudes de reservation d'un compte sur une annee glissante : tendances (heures, jours de la semaine) et
 * calendrier facon « contributions » (une case par jour). Aucune donnee d'un autre compte. Les ressources et creneaux
 * supprimes comptent encore (historique juste) ; les jours ouverts viennent des ressources actives du moment.
 */
final class AccountHabits
{
    /** 53 semaines : de quoi remplir la grille du calendrier sans la rendre lente. */
    public const DAYS = 371;

    private function __construct(
        public readonly int $total,
        /** @var array<int, int> heure (0-23) affichee => nombre de reservations */
        public readonly array $byHour,
        /** @var ?array{0: int, 1: int} tranche horaire dominante [debut, fin[ (heures), ou null */
        public readonly ?array $peakHours,
        /** @var array<int, int> jour de semaine (1=lundi..7=dimanche) => nombre */
        public readonly array $byWeekday,
        /** jour de semaine le plus frequent (1-7), ou null */
        public readonly ?int $peakWeekday,
        /** @var list<list<?array{date: string, state: string, count: int, level: int}>> semaines (lundi->dimanche) ; case nulle = hors periode */
        public readonly array $weeks,
        /** @var list<array{label: string, span: int}> mois au-dessus des colonnes du calendrier */
        public readonly array $months,
    ) {}

    public static function for(User $user): self
    {
        $today = CarbonImmutable::today();
        $from = $today->subDays(self::DAYS - 1);

        $rows = DB::table('reservations as r')
            ->join('slots as s', 's.id', '=', 'r.slot_id')
            ->where('r.user_id', $user->id)
            ->whereDate('r.reservation_date', '>=', $from->toDateString())
            ->whereDate('r.reservation_date', '<=', $today->toDateString())
            ->get(['r.reservation_date', 's.start_time']);

        $perDay = [];      // 'Y-m-d' => nombre
        $byHour = [];      // 0-23 => nombre
        $byWeekday = array_fill_keys(range(1, 7), 0);
        foreach ($rows as $row) {
            $day = substr((string) $row->reservation_date, 0, 10);
            $perDay[$day] = ($perDay[$day] ?? 0) + 1;
            $hour = (int) substr((string) $row->start_time, 0, 2);
            $byHour[$hour] = ($byHour[$hour] ?? 0) + 1;
            $byWeekday[(int) CarbonImmutable::parse($day)->dayOfWeekIso] += 1;
        }

        $openWeekdays = self::openWeekdays();

        return new self(
            total: $rows->count(),
            byHour: self::hourRange($byHour),
            peakHours: self::peakHours($byHour),
            byWeekday: $byWeekday,
            peakWeekday: self::peak($byWeekday),
            weeks: self::weeks($today, $perDay, $openWeekdays),
            months: self::months($today),
        );
    }

    /**
     * Jours de la semaine (1-7) ou au moins une ressource active, avec au moins un creneau actif, est ouverte.
     * L'ouverture d'un jour vient de Resource::isOpenOn() (meme regle que le site) : une ressource sans creneau actif
     * ne compte pas, et un jour ferme sur la ressource (closed_days, enregistre en chaine par le formulaire) est ferme.
     */
    private static function openWeekdays(): array
    {
        $resources = Resource::query()->where('is_active', true)->whereHas('activeSlots')->get();
        $monday = CarbonImmutable::today()->startOfWeek(CarbonInterface::MONDAY);
        $open = [];
        foreach (range(1, 7) as $weekday) {
            $date = $monday->addDays($weekday - 1)->toDateString();
            foreach ($resources as $resource) {
                if ($resource->isOpenOn($date)) {
                    $open[$weekday] = true;
                    break;
                }
            }
        }

        return $open;
    }

    /** Semaines lundi->dimanche, de la premiere a aujourd'hui ; chaque jour porte son etat. */
    private static function weeks(CarbonImmutable $today, array $perDay, array $openWeekdays): array
    {
        $cursor = $today->subDays(self::DAYS - 1)->startOfWeek(CarbonInterface::MONDAY);
        $weeks = [];
        while ($cursor->lessThanOrEqualTo($today)) {
            $week = [];
            foreach (range(0, 6) as $offset) {
                $day = $cursor->addDays($offset);
                $week[] = $day->greaterThan($today) ? null : self::cell($day, $perDay, $openWeekdays);
            }
            $weeks[] = $week;
            $cursor = $cursor->addWeek();
        }

        return $weeks;
    }

    /** Etat d'un jour : reserve (niveau 1-4 selon le nombre), ouvert sans reservation, ou etablissement ferme. */
    private static function cell(CarbonImmutable $day, array $perDay, array $openWeekdays): array
    {
        $date = $day->toDateString();
        $count = $perDay[$date] ?? 0;
        if ($count > 0) {
            $level = match (true) {
                $count >= 5 => 4,
                $count >= 3 => 3,
                $count >= 2 => 2,
                default => 1,
            };

            return ['date' => $date, 'state' => 'reserved', 'count' => $count, 'level' => $level];
        }
        $state = isset($openWeekdays[$day->dayOfWeekIso]) ? 'open' : 'closed';

        return ['date' => $date, 'state' => $state, 'count' => 0, 'level' => 0];
    }

    /** @return list<array{label: string, span: int}> un libelle de mois par groupe de colonnes (semaines) */
    private static function months(CarbonImmutable $today): array
    {
        $cursor = $today->subDays(self::DAYS - 1)->startOfWeek(CarbonInterface::MONDAY);
        $months = [];
        while ($cursor->lessThanOrEqualTo($today)) {
            $label = ucfirst($cursor->translatedFormat('M'));
            if ($months !== [] && end($months)['label'] === $label) {
                $months[count($months) - 1]['span']++;
            } else {
                $months[] = ['label' => $label, 'span' => 1];
            }
            $cursor = $cursor->addWeek();
        }

        return $months;
    }

    /** Plage d'heures a afficher : de l'ouverture des ressources aux heures reellement reservees, bornes comprises. */
    private static function hourRange(array $byHour): array
    {
        $hours = array_keys($byHour);
        foreach (Resource::query()->where('is_active', true)->get(['open_time', 'close_time']) as $resource) {
            $hours[] = (int) substr((string) $resource->open_time, 0, 2);
            $hours[] = max(0, (int) substr((string) $resource->close_time, 0, 2) - 1);
        }
        if ($hours === []) {
            $hours = [8, 18];
        }
        $range = [];
        foreach (range(min($hours), max($hours)) as $hour) {
            $range[$hour] = $byHour[$hour] ?? 0;
        }

        return $range;
    }

    /** Tranche [debut, fin[ qui concentre les reservations : heures a au moins la moitie du maximum. */
    private static function peakHours(array $byHour): ?array
    {
        if ($byHour === []) {
            return null;
        }
        $threshold = max($byHour) / 2;
        $strong = array_keys(array_filter($byHour, fn (int $count) => $count >= $threshold));

        return [min($strong), max($strong) + 1];
    }

    /** Cle du plus grand nombre strictement positif, ou null. */
    private static function peak(array $counts): ?int
    {
        $max = max([0, ...array_values($counts)]);

        return $max === 0 ? null : (int) array_search($max, $counts, true);
    }
}
