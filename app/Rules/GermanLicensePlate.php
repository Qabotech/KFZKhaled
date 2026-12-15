<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * German licence plate (Kennzeichen): district (1–3 letters, incl. umlauts),
 * recognition letters (1–2), number (1–4 digits, no leading zero), optional
 * E (electric) or H (historic) suffix. The official limit of 8 characters in
 * total is deliberately not enforced, so "ESW-AB 1234" is accepted. Longest
 * normalized form: 12 characters ("ESW-AB 1234E") = appointments.vehicle_plate.
 *
 * Keep PATTERN in sync with resources/js/booking/validation.ts
 * (checked by tests/Unit/GermanLicensePlateTest.php).
 */
final class GermanLicensePlate implements ValidationRule
{
    public const PATTERN = '^([A-ZÄÖÜ]{1,3})([- ]?)([A-Z]{1,2})[- ]?([1-9][0-9]{0,3})([EH]?)$';

    public const MESSAGE = 'Bitte geben Sie ein gültiges deutsches Kennzeichen ein (z. B. ESW-AB 123).';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || self::parse($value) === null) {
            $fail(self::MESSAGE);
        }
    }

    /**
     * Normalized form for storage and display: "ESW-AB 123".
     * Without a separator between district and letters the split is
     * ambiguous (B-AB vs. BA-B), so such input is kept compact ("BAB123").
     * Invalid input is only uppercased/trimmed (validation rejects it).
     */
    public static function normalize(string $value): string
    {
        $parts = self::parse($value);

        if ($parts === null) {
            return self::clean($value);
        }

        [$district, $separator, $letters, $number, $suffix] = $parts;

        return $separator === ''
            ? $district.$letters.$number.$suffix
            : "{$district}-{$letters} {$number}{$suffix}";
    }

    /** @return array{string, string, string, string, string}|null */
    private static function parse(string $value): ?array
    {
        $clean = self::clean($value);

        if (! preg_match('/'.self::PATTERN.'/u', $clean, $m)) {
            return null;
        }

        return [$m[1], $m[2], $m[3], $m[4], $m[5]];
    }

    /** Uppercase, trim, unify separators ("esw – ab  123" → "ESW-AB 123"). */
    private static function clean(string $value): string
    {
        $value = mb_strtoupper(trim($value));
        $value = (string) preg_replace('/\s*[-‐–—]\s*/u', '-', $value);

        return (string) preg_replace('/\s+/u', ' ', $value);
    }
}
