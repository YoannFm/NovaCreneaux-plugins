<?php

namespace NovaPlugin\Livres;

/** ISBN : un ISBN-10 ou ISBN-13 saisi avec ou sans tirets devient un ISBN-13, s'il est valide (cle de controle). */
final class Isbn
{
    public static function normalize(?string $value): ?string
    {
        $digits = strtoupper(preg_replace('/[\s-]/', '', (string) $value));
        if (preg_match('/^\d{9}[\dX]$/', $digits) === 1) {
            return self::validTen($digits) ? self::withCheck('978' . substr($digits, 0, 9)) : null;
        }
        if (preg_match('/^97[89]\d{10}$/', $digits) === 1) {
            return self::withCheck(substr($digits, 0, 12)) === $digits ? $digits : null;
        }

        return null;
    }

    private static function validTen(string $isbn): bool
    {
        $sum = 0;
        foreach (str_split($isbn) as $i => $char) {
            $sum += ($char === 'X' ? 10 : (int) $char) * (10 - $i);
        }

        return $sum % 11 === 0;
    }

    private static function withCheck(string $twelve): string
    {
        $sum = 0;
        foreach (str_split($twelve) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 1 : 3);
        }

        return $twelve . ((10 - $sum % 10) % 10);
    }
}
