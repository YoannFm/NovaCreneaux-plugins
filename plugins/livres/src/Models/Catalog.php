<?php

namespace NovaPlugin\Livres\Models;

use App\Models\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Catalogue d'une ressource et ses regles : stock compte en quantite ou exemplaire par exemplaire, prets enregistres
 * par le personnel (manuel) ou reserves en ligne, delai pour venir chercher un livre reserve, duree d'un pret.
 * Une ressource sans ligne n'a pas de catalogue ; un catalogue coupe garde ses livres.
 */
class Catalog extends Model
{
    public const STOCK_QUANTITY = 'quantity';
    public const STOCK_COPIES = 'copies';
    public const STOCK_MODES = [self::STOCK_QUANTITY => 'Une quantité par livre', self::STOCK_COPIES => 'Exemplaire par exemplaire (code de chacun)'];

    public const LOAN_MANUAL = 'manual';
    public const LOAN_ONLINE = 'online';
    public const LOAN_MODES = [self::LOAN_MANUAL => 'Le personnel enregistre chaque prêt', self::LOAN_ONLINE => 'Chacun réserve en ligne, puis vient chercher le livre'];

    public const DEFAULTS = ['is_active' => true, 'stock_mode' => self::STOCK_QUANTITY, 'loan_mode' => self::LOAN_MANUAL, 'pickup_days' => 3, 'loan_days' => 15];

    protected $table = 'plugin_livres_catalogs';
    protected $primaryKey = 'resource_id';
    public $incrementing = false;
    protected $fillable = ['resource_id', 'is_active', 'stock_mode', 'loan_mode', 'pickup_days', 'loan_days'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'pickup_days' => 'integer', 'loan_days' => 'integer'];
    }

    public static function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
            'stock_mode' => ['required', 'string', Rule::in(array_keys(self::STOCK_MODES))],
            'loan_mode' => ['required', 'string', Rule::in(array_keys(self::LOAN_MODES))],
            'pickup_days' => ['required', 'integer', 'min:1', 'max:30'],
            'loan_days' => ['required', 'integer', 'min:1', 'max:365'],
        ];
    }

    /** Reglages de la ressource, ceux d'origine si elle n'a pas encore de catalogue (non enregistre). */
    public static function for(Resource $resource): self
    {
        return self::find($resource->id) ?? new self(['resource_id' => $resource->id, 'is_active' => false] + self::DEFAULTS);
    }

    /** Ressources (non supprimees) dont le catalogue est ouvert. */
    public static function activeResources()
    {
        return Resource::whereIn('id', self::where('is_active', true)->select('resource_id'))->orderBy('name')->get();
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class);
    }

    /** Catalogue ouvert d'une ressource qui existe encore (une ressource supprimee ne prete plus). */
    public function isOpen(): bool
    {
        return $this->is_active && $this->resource !== null;
    }

    public function byCopies(): bool
    {
        return $this->stock_mode === self::STOCK_COPIES;
    }

    public function isOnline(): bool
    {
        return $this->loan_mode === self::LOAN_ONLINE;
    }
}
