<?php

namespace NovaPlugin\Livres\Models;

use Illuminate\Database\Eloquent\Model;

/** Nombre de livres en meme temps pour un role ; sans ligne, le reglage `max_par_defaut` s'applique. */
class RoleLimit extends Model
{
    protected $table = 'plugin_livres_role_limits';
    protected $primaryKey = 'role_id';
    public $incrementing = false;
    protected $fillable = ['role_id', 'max_books'];

    protected function casts(): array
    {
        return ['max_books' => 'integer'];
    }
}
