<?php

namespace NovaPlugin\Astuces\Models;

use App\Plugins\PluginTips;
use Illuminate\Database\Eloquent\Model;

/** Astuce ecrite par l'administration ; son lien est une adresse (http, https ou chemin du site), pas une route. */
class CustomTip extends Model
{
    public const ID_PREFIX = 'astuces.perso-';

    protected $table = 'plugin_astuces_custom';
    protected $fillable = ['place', 'text', 'url', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public static function rules(): array
    {
        return [
            'place' => ['required', 'in:' . implode(',', PluginTips::PLACES)],
            'text' => ['required', 'string', 'max:' . PluginTips::TEXT_MAX],
            // Adresse web ou chemin du site (/...), jamais javascript: ni //autre-site
            'url' => ['nullable', 'string', 'max:255', 'regex:#^(https?://[^\s]+|/(?!/)[^\s]*)$#'],
        ];
    }

    public function tipId(): string
    {
        return self::ID_PREFIX . $this->id;
    }

    public function html(): string
    {
        return PluginTips::html($this->text, $this->url);
    }
}
