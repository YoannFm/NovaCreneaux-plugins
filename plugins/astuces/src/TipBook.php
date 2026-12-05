<?php

namespace NovaPlugin\Astuces;

use App\Models\User;
use App\Plugins\PluginTips;
use Illuminate\Support\Facades\DB;
use NovaPlugin\Astuces\Models\CustomTip;

/**
 * Astuces a montrer : celles declarees par le site et les extensions (PluginTips, deja filtrees par permission et
 * condition) moins celles coupees par l'administration, plus celles qu'elle a ecrites. Rien pour un compte qui les a
 * masquees dans Mon profil.
 */
class TipBook
{
    private const DISABLED = 'plugin_astuces_disabled';
    private const HIDDEN = 'plugin_astuces_hidden';

    public function __construct(private PluginTips $tips) {}

    /** @return list<string> HTML echappe de chaque astuce, dans un ordre melange */
    public function shownFor(User $user, string $place): array
    {
        if ($this->hiddenFor($user) || ($place === PluginTips::ADMIN && ! $user->hasAdminAccess())) {
            return [];
        }
        $disabled = $this->disabledIds();
        $declared = array_filter($this->tips->for($user, $place), fn (array $tip) => ! in_array($tip['id'], $disabled, true));
        $custom = CustomTip::where('place', $place)->where('is_active', true)->get()->map->html()->all();
        $html = [...array_column($declared, 'html'), ...$custom];
        shuffle($html);

        return $html;
    }

    /** @return list<string> */
    public function disabledIds(): array
    {
        return DB::table(self::DISABLED)->pluck('tip_id')->all();
    }

    public function setDisabled(string $tipId, bool $disabled): void
    {
        $disabled ? DB::table(self::DISABLED)->insertOrIgnore(['tip_id' => $tipId]) : DB::table(self::DISABLED)->where('tip_id', $tipId)->delete();
    }

    public function hiddenFor(User $user): bool
    {
        return DB::table(self::HIDDEN)->where('user_id', $user->id)->exists();
    }

    public function setHidden(User $user, bool $hidden): void
    {
        $hidden ? DB::table(self::HIDDEN)->insertOrIgnore(['user_id' => $user->id]) : $this->forget($user->id);
    }

    public function forget(int $userId): void
    {
        DB::table(self::HIDDEN)->where('user_id', $userId)->delete();
    }
}
