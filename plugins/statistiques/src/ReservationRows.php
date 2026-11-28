<?php

namespace NovaPlugin\Statistiques;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reservations d'une periode, reduites aux colonnes utiles aux statistiques (jamais de nom ni d'adresse).
 * Les ressources et creneaux supprimes comptent encore : l'historique reste juste. Les regroupements se font en PHP,
 * identiques sur MySQL, MariaDB et SQLite.
 */
final class ReservationRows
{
    /** @return Collection<int, object{day: string, user_id: int, start_time: string, resource_id: int, resource: string, classe: ?string}> */
    public static function in(Period $period, ?int $resourceId = null): Collection
    {
        return DB::table('reservations as r')
            ->join('slots as s', 's.id', '=', 'r.slot_id')
            ->join('resources as res', 'res.id', '=', 's.resource_id')
            ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
            ->whereDate('r.reservation_date', '>=', $period->from->toDateString())
            ->whereDate('r.reservation_date', '<=', $period->to->toDateString())
            ->when($resourceId !== null, fn ($query) => $query->where('res.id', $resourceId))
            ->get(['r.reservation_date', 'r.user_id', 's.start_time', 'res.id as resource_id', 'res.name as resource', 'u.classe'])
            // La date est rangee avec ou sans heure selon la base : seul le jour compte
            ->map(fn (object $row) => (object) (['day' => substr((string) $row->reservation_date, 0, 10)] + (array) $row));
    }
}
