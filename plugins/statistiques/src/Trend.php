<?php

namespace NovaPlugin\Statistiques;

/** Evolution d'un nombre par rapport au precedent. */
final class Trend
{
    /** En pourcentage arrondi, ou null si le precedent est nul (rien a comparer). */
    public static function percent(int $current, int $previous): ?int
    {
        return $previous === 0 ? null : (int) round(($current - $previous) * 100 / $previous);
    }
}
