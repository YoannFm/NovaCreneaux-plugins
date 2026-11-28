<?php

namespace NovaPlugin\Presences;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use NovaPlugin\Presences\Models\Mark;

/** Bilan des absences d'une periode, par compte : seulement les comptes que la personne qui le consulte gere. */
final class AbsenceSummary
{
    /** @return Collection<int, array{user: User, marked: int, absent: int, excused: int}> les plus absents en premier */
    public static function for(User $staff, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $manageable = User::manageableBy($staff)->pluck('id')->flip();

        return Mark::with('user')
            ->whereDate('reservation_date', '>=', $from->toDateString())->whereDate('reservation_date', '<=', $to->toDateString())
            ->get()
            ->filter(fn (Mark $mark) => $mark->user !== null && $manageable->has($mark->user_id))
            ->groupBy('user_id')
            ->map(fn (Collection $marks) => [
                'user' => $marks->first()->user,
                'marked' => $marks->count(),
                'absent' => $marks->where('status', Mark::ABSENT)->count(),
                'excused' => $marks->where('status', Mark::EXCUSED)->count(),
            ])
            ->filter(fn (array $row) => $row['absent'] + $row['excused'] > 0)
            ->sortBy([['absent', 'desc'], ['excused', 'desc'], [fn (array $row) => $row['user']->name, 'asc']])
            ->values();
    }
}
