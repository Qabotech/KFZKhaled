<?php

namespace App\Support;

use App\Models\Appointment;
use Carbon\CarbonImmutable;

/**
 * Minimal RFC 5545 calendar file for one appointment (no dependency).
 * Times are written in UTC ("Z"), which every calendar client converts.
 */
final class IcsCalendar
{
    public static function forAppointment(Appointment $appointment, string $cancelUrl): string
    {
        $shop = config('shop');
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $location = "{$shop['name']}, {$shop['address']['street']}, {$shop['address']['zip_city']}";
        $description = implode("\n", [
            'Buchungsnummer: '.$appointment->reference,
            'Leistungen: '.$appointment->services->pluck('name')->join(', '),
            'Fahrzeug: '.$appointment->vehicle_plate,
            'Telefon Werkstatt: '.$shop['phone'],
            'Termin stornieren: '.$cancelUrl,
        ]);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.self::escape($shop['name']).'//Terminbuchung//DE',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$appointment->cancellation_token.'@'.$host,
            'DTSTAMP:'.self::utc(CarbonImmutable::now()),
            'DTSTART:'.self::utc($appointment->starts_at),
            'DTEND:'.self::utc($appointment->ends_at),
            'SUMMARY:'.self::escape('Werkstatttermin – '.$shop['name']),
            'LOCATION:'.self::escape($location),
            'DESCRIPTION:'.self::escape($description),
            'STATUS:CONFIRMED',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    private static function utc(CarbonImmutable $time): string
    {
        return $time->utc()->format('Ymd\THis\Z');
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $text);
    }

    /** Fold lines longer than 75 octets without splitting UTF-8 characters. */
    private static function fold(string $line): string
    {
        $folded = '';
        $current = '';
        $limit = 75; // continuation lines start with a space, so they get 74

        foreach (mb_str_split($line) as $char) {
            if (strlen($current) + strlen($char) > $limit) {
                $folded .= $current."\r\n ";
                $current = '';
                $limit = 74;
            }
            $current .= $char;
        }

        return $folded.$current;
    }
}
