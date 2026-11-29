<?php

namespace NovaPlugin\Attente\Models;

use App\Models\Slot;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Entry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'plugin_attente_entries';
    protected $fillable = ['user_id', 'slot_id', 'reservation_date', 'notified_at'];

    protected function casts(): array
    {
        return ['reservation_date' => 'date:Y-m-d', 'notified_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function slot()
    {
        return $this->belongsTo(Slot::class)->withTrashed();
    }

    /** Inscriptions encore utiles : jour pas passe, creneau pas supprime (un creneau supprime n'a plus de place a liberer). */
    public function scopeWaiting(Builder $query): Builder
    {
        return $query->whereDate('reservation_date', '>=', today()->toDateString())
            ->whereHas('slot', fn (Builder $slot) => $slot->whereNull('deleted_at'));
    }

    /** Tache quotidienne : retire les inscriptions qui ne servent plus. */
    public static function purge(): void
    {
        self::whereNot(fn (Builder $query) => $query->waiting())->delete();
    }

    /** File d'un creneau un jour donne, dans l'ordre d'arrivee. */
    public function scopeQueue(Builder $query, int $slotId, string $date): Builder
    {
        return $query->where('slot_id', $slotId)->whereDate('reservation_date', $date)->orderBy('id');
    }

    /** Rang dans la file (1 = la prochaine place). */
    public function position(): int
    {
        return self::queue($this->slot_id, $this->reservation_date->toDateString())->where('id', '<=', $this->id)->count();
    }
}
