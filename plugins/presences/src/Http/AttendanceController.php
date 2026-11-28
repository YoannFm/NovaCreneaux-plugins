<?php

namespace NovaPlugin\Presences\Http;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\ActivityLogger;
use App\Support\QueryFilters;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use NovaPlugin\Presences\AbsencePolicy;
use NovaPlugin\Presences\Models\Mark;

/** Appel d'une journee : chaque reservation, par ressource et creneau, marquee presente ou absente. */
class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $filters = QueryFilters::valid($request, ['date' => 'date_format:Y-m-d|before_or_equal:today']);
        $day = CarbonImmutable::parse($filters['date'] ?? today());
        $reservations = $this->reservationsOf($day);

        return view('presences::index', [
            'day' => $day,
            'slots' => $reservations->groupBy(fn (Reservation $r) => $r->slot_id)
                ->sortBy(fn ($group) => [$group->first()->slot->resource->name, $group->first()->slot->start_time]),
            'marks' => Mark::whereIn('reservation_id', $reservations->modelKeys())->pluck('status', 'reservation_id'),
        ]);
    }

    public function store(Request $request, AbsencePolicy $policy): RedirectResponse
    {
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'marks' => 'nullable|array',
            'marks.*' => 'nullable|in:' . Mark::PRESENT . ',' . Mark::ABSENT,
        ]);
        $day = CarbonImmutable::parse($data['date']);
        $statuses = array_filter($data['marks'] ?? [], fn ($status, $id) => is_int($id), ARRAY_FILTER_USE_BOTH);
        $reservations = $this->reservationsOf($day)->only(array_keys($statuses));

        $newlyAbsent = [];
        foreach ($reservations as $reservation) {
            $status = $statuses[$reservation->id];
            $mark = Mark::firstWhere('reservation_id', $reservation->id);
            if ($status === null) {
                $mark?->delete();
                continue;
            }
            if ($status === Mark::ABSENT && $mark?->status !== Mark::ABSENT) {
                $newlyAbsent[$reservation->user_id] = $reservation->user;
            }
            Mark::updateOrCreate(['reservation_id' => $reservation->id], [
                'user_id' => $reservation->user_id, 'reservation_date' => $day->toDateString(), 'status' => $status, 'marked_by' => $request->user()->id,
            ]);
        }
        ActivityLogger::log('Appel enregistré', $day->format('d/m/Y') . ' : ' . count($reservations) . ' réservation(s)');

        $sanctions = array_filter(array_map(fn ($student) => $policy->apply($student, $request->user()), $newlyAbsent));

        return redirect()->route('admin.plugin.presences.index', ['date' => $day->toDateString()])
            ->with('success', 'Appel enregistré.')
            ->with('warning', $sanctions ? implode(' ', $sanctions) : null);
    }

    /** Reservations du jour, avec leur creneau et leur titulaire, par identifiant. */
    private function reservationsOf(CarbonImmutable $day)
    {
        return Reservation::with('slot.resource', 'user')->whereDate('reservation_date', $day->toDateString())->get()
            ->filter(fn (Reservation $r) => $r->user !== null)->keyBy('id');
    }
}
