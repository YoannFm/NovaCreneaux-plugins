<?php

namespace NovaPlugin\Agenda;

use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** Fichier iCalendar (RFC 5545) des reservations d'un compte : heures en UTC, textes echappes, lignes pliees. */
final class IcsCalendar
{
    /** @param  Collection<int, Reservation>  $reservations  avec slot.resource */
    public static function render(string $name, Collection $reservations, string $host): string
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//NovaCreneaux//Agenda//FR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:' . self::text($name), 'REFRESH-INTERVAL;VALUE=DURATION:PT1H', 'X-PUBLISHED-TTL:PT1H'];
        $stamp = self::utc(Carbon::now());
        foreach ($reservations as $reservation) {
            $day = $reservation->reservation_date->toDateString();
            $lines = [...$lines,
                'BEGIN:VEVENT',
                "UID:reservation-{$reservation->id}@{$host}",
                "DTSTAMP:{$stamp}",
                'DTSTART:' . self::utc(Carbon::parse("{$day} {$reservation->slot->start_time}")),
                'DTEND:' . self::utc(Carbon::parse("{$day} {$reservation->slot->end_time}")),
                'SUMMARY:' . self::text("{$reservation->slot->resource->name} - {$reservation->slot->name}"),
                'LOCATION:' . self::text($reservation->slot->resource->name),
                'END:VEVENT',
            ];
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(self::fold(...), $lines)) . "\r\n";
    }

    private static function utc(Carbon $time): string
    {
        return $time->copy()->utc()->format('Ymd\THis\Z');
    }

    /** Antislash, point-virgule, virgule et retours a la ligne echappes. */
    private static function text(string $value): string
    {
        return str_replace(["\\", ';', ',', "\r\n", "\n", "\r"], ["\\\\", '\;', '\\,', '\\n', '\\n', ''], $value);
    }

    /** Lignes de 75 octets au plus, sans couper un caractere UTF-8 ; la suite commence par une espace. */
    private static function fold(string $line): string
    {
        $out = '';
        $length = 0;
        foreach (mb_str_split($line) as $char) {
            if ($length + strlen($char) > 75) {
                $out .= "\r\n ";
                $length = 1;
            }
            $out .= $char;
            $length += strlen($char);
        }

        return $out;
    }
}
