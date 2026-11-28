<?php

namespace NovaPlugin\Presences\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Mark extends Model
{
    public const PRESENT = 'present';
    public const ABSENT = 'absent';
    /** Absence justifiee : notee, jamais comptee pour une sanction. */
    public const EXCUSED = 'excused';
    public const STATUSES = [self::PRESENT, self::ABSENT, self::EXCUSED];
    /** Libelle de chaque statut (pages, exports) ; une reservation sans ligne est « Non pointé ». */
    public const LABELS = [self::PRESENT => 'Présent', self::ABSENT => 'Absent', self::EXCUSED => 'Justifié'];
    public const UNMARKED_LABEL = 'Non pointé';
    public const NOTE_MAX = 255;

    protected $table = 'plugin_presences_marks';
    protected $fillable = ['reservation_id', 'user_id', 'reservation_date', 'status', 'note', 'marked_by', 'sanctioned_at'];

    protected function casts(): array
    {
        return ['reservation_date' => 'date:Y-m-d', 'sanctioned_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Absences non justifiees d'un compte pas encore comptees dans une sanction, depuis $since. */
    public function scopeUnsanctionedAbsences(Builder $query, int $userId, string $since): Builder
    {
        return $query->where('user_id', $userId)->where('status', self::ABSENT)->whereNull('sanctioned_at')
            ->whereDate('reservation_date', '>=', $since);
    }
}
