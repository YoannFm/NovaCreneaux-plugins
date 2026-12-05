<?php

namespace NovaPlugin\Livres\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Un pret ou une reservation. Reserve (en ligne, a venir chercher avant `pickup_until`), puis emprunte (a rendre le
 * `due_on`), puis rendu ; ou annule, ou expire (pas venu le chercher). Seuls les deux premiers occupent un livre.
 */
class Loan extends Model
{
    public const RESERVED = 'reserved';
    public const BORROWED = 'borrowed';
    public const RETURNED = 'returned';
    public const CANCELLED = 'cancelled';
    public const EXPIRED = 'expired';
    public const ACTIVE = [self::RESERVED, self::BORROWED];

    protected $table = 'plugin_livres_loans';
    protected $fillable = ['book_id', 'copy_id', 'user_id', 'status', 'pickup_until', 'borrowed_at', 'due_on', 'ended_at', 'reminded_at', 'overdue_mailed_at'];

    protected function casts(): array
    {
        return ['pickup_until' => 'date:Y-m-d', 'borrowed_at' => 'datetime', 'due_on' => 'date:Y-m-d', 'ended_at' => 'datetime',
            'reminded_at' => 'datetime', 'overdue_mailed_at' => 'datetime'];
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function copy()
    {
        return $this->belongsTo(Copy::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE);
    }

    /** Empruntes et pas rendus apres la date de retour. */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', self::BORROWED)->whereDate('due_on', '<', today()->toDateString());
    }

    public function isReserved(): bool
    {
        return $this->status === self::RESERVED;
    }

    public function isBorrowed(): bool
    {
        return $this->status === self::BORROWED;
    }

    public function isOverdue(): bool
    {
        return $this->isBorrowed() && $this->due_on->lt(today());
    }
}
