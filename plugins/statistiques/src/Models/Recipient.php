<?php

namespace NovaPlugin\Statistiques\Models;

use Illuminate\Database\Eloquent\Model;

/** Choix de l'administrateur pour un destinataire du bilan (voir la migration). */
class Recipient extends Model
{
    public const SKIP = 'skip';
    public const REDIRECT = 'redirect';
    public const EXTRA = 'extra';
    /** Pas de ligne pour ce compte : il recoit le bilan a son adresse. */
    public const ACCOUNT = 'account';

    protected $table = 'plugin_statistiques_recipients';
    protected $fillable = ['user_id', 'mode', 'email', 'label'];
}
