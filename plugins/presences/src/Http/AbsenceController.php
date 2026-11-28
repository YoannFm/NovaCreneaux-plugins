<?php

namespace NovaPlugin\Presences\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Plugins\PluginSettings;
use App\Support\QueryFilters;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use NovaPlugin\Presences\Models\Mark;
use NovaPlugin\Presences\PresencesProvider;

/** Bilan des absences d'une periode, par compte : seulement les comptes que la personne gere. */
class AbsenceController extends Controller
{
    public function index(Request $request, PluginSettings $settings)
    {
        $filters = QueryFilters::valid($request, ['from' => 'date_format:Y-m-d', 'to' => 'date_format:Y-m-d']);
        $to = CarbonImmutable::parse($filters['to'] ?? today());
        $from = CarbonImmutable::parse($filters['from'] ?? $to->subDays($settings->get(PresencesProvider::ID, 'periode_jours') - 1));
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        $manageable = User::manageableBy($request->user())->pluck('id')->flip();
        $rows = Mark::with('user')
            ->whereDate('reservation_date', '>=', $from->toDateString())->whereDate('reservation_date', '<=', $to->toDateString())
            ->get()
            ->filter(fn (Mark $mark) => $mark->user !== null && $manageable->has($mark->user_id))
            ->groupBy('user_id')
            ->map(fn ($marks) => [
                'user' => $marks->first()->user,
                'marked' => $marks->count(),
                'absent' => $marks->where('status', Mark::ABSENT)->count(),
            ])
            ->sortBy([['absent', 'desc'], ['marked', 'desc']])
            ->values();

        return view('presences::summary', ['rows' => $rows, 'from' => $from, 'to' => $to]);
    }
}
