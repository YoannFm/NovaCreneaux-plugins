<?php

namespace NovaPlugin\Agenda\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Adresse personnelle de l'agenda d'un compte (voir la migration). */
class Feed extends Model
{
    protected $table = 'plugin_agenda_feeds';
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $fillable = ['user_id', 'token_hash', 'token'];
    protected $hidden = ['token', 'token_hash'];

    protected function casts(): array
    {
        return ['token' => 'encrypted'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Adresse du compte, creee au premier besoin ; $renew : nouvelle adresse, l'ancienne ne fonctionne plus. */
    public static function for(User $user, bool $renew = false): self
    {
        $feed = self::find($user->id);
        if ($feed !== null && ! $renew) {
            return $feed;
        }
        $token = Str::random(40);

        return self::updateOrCreate(['user_id' => $user->id], ['token' => $token, 'token_hash' => self::hash($token)]);
    }

    public static function findByToken(string $token): ?self
    {
        return self::with('user')->firstWhere('token_hash', self::hash($token));
    }
}
