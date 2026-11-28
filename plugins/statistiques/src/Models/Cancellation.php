<?php

namespace NovaPlugin\Statistiques\Models;

use App\Events\ReservationCancelled;
use Illuminate\Database\Eloquent\Model;

/** Trace d'une reservation annulee (sans compte ni nom). */
class Cancellation extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'plugin_statistiques_cancellations';
    protected $fillable = ['reservation_date', 'resource_id', 'cancelled_by'];

    protected function casts(): array
    {
        return ['reservation_date' => 'date:Y-m-d'];
    }

    public static function record(ReservationCancelled $event): void
    {
        self::create([
            'reservation_date' => $event->reservation->reservation_date->toDateString(),
            'resource_id' => $event->reservation->slot?->resource_id,
            'cancelled_by' => $event->cancelledBy,
        ]);
    }

    /** Efface les traces d'annulations de seances plus anciennes que $days jours. @return int nombre efface */
    public static function purgeOlderThan(int $days): int
    {
        return self::whereDate('reservation_date', '<', today()->subDays($days)->toDateString())->delete();
    }
}
