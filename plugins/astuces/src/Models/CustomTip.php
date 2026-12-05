<?php

namespace NovaPlugin\Astuces\Models;

use App\Plugins\PluginTips;
use Illuminate\Database\Eloquent\Model;
use NovaPlugin\Astuces\TipText;

/** Astuce ecrite par l'administration ; son lien est une adresse (voir TipText), pas une route. */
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
            'text' => ['required', 'string', 'max:' . PluginTips::TEXT_MAX, TipText::textRule()],
            'url' => TipText::urlRules(),
        ];
    }

    public function tipId(): string
    {
        return self::ID_PREFIX . $this->id;
    }

    public function html(): string
    {
        return TipText::html($this->text, $this->url);
    }
}
