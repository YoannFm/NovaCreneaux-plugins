<?php

namespace NovaPlugin\Livres\Models;

use Illuminate\Database\Eloquent\Model;

/** Un exemplaire d'un livre, reconnu par son code (cote ou code-barres de l'etablissement). */
class Copy extends Model
{
    public const CODE_MAX = 50;

    protected $table = 'plugin_livres_copies';
    protected $fillable = ['book_id', 'code'];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    /** Exemplaire actuellement entre les mains de quelqu'un. */
    public function isOut(): bool
    {
        return Loan::where('copy_id', $this->id)->where('status', Loan::BORROWED)->exists();
    }
}
