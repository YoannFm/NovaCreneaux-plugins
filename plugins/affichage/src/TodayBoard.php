<?php

namespace NovaPlugin\Affichage;

use App\Models\Resource;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;

/** Ce qu'affiche l'ecran : pour chaque ressource active, ses creneaux du jour avec les places libres (aucun nom). */
class TodayBoard
{
    public const PAST = 'past';
    public const NOW = 'now';
    public const LATER = 'later';

    public function __construct(private AvailabilityService $availability) {}

    /** @return list<array{name: string, open: bool, slots: list<array{name: string, start: string, end: string, free: int, capacity: int, state: string}>}> */
    public function rows(CarbonImmutable $now): array
    {
        $today = $now->toDateString();
        $time = $now->format('H:i:s');
        $resources = Resource::with('activeSlots')->where('is_active', true)->orderBy('name')->get();
        $free = $this->availability->freeSpots($resources->flatMap->activeSlots, [$today]);

        return $resources->map(fn (Resource $resource) => [
            'name' => $resource->name,
            'open' => $resource->isOpenOn($today),
            'slots' => $resource->activeSlots->sortBy('start_time')->map(fn ($slot) => [
                'name' => $slot->name,
                'start' => substr($slot->start_time, 0, 5),
                'end' => substr($slot->end_time, 0, 5),
                'free' => max(0, $free[$slot->id][$today] ?? $slot->max_capacity),
                'capacity' => $slot->max_capacity,
                'state' => $time >= $slot->end_time ? self::PAST : ($time >= $slot->start_time ? self::NOW : self::LATER),
            ])->values()->all(),
        ])->all();
    }
}
