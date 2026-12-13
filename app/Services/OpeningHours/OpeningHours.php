<?php

namespace App\Services\OpeningHours;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * Single source of the shop's weekly opening hours.
 *
 * Hours synced from Google Maps (php artisan opening-hours:sync) are stored
 * in storage/app/private/opening-hours.json and win; without a valid synced
 * file, config('shop.opening_hours') is used. Bound as a singleton, so the
 * file is read at most once per request.
 */
final class OpeningHours
{
    public const FILE = 'opening-hours.json';

    private const DAY_NAMES = [
        1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag',
        5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag',
    ];

    /** @var array{hours: array<int, list<array{0: string, 1: string}>>, synced_at: string}|false|null */
    private array|false|null $synced = null;

    /**
     * ISO weekday (1 = Monday … 7 = Sunday) => sorted list of [open, close] (HH:MM).
     *
     * @return array<int, list<array{0: string, 1: string}>>
     */
    public function weekly(): array
    {
        return $this->synced()['hours'] ?? config('shop.opening_hours');
    }

    /** "google" when synced hours are in use, otherwise "config". */
    public function source(): string
    {
        return $this->synced() ? 'google' : 'config';
    }

    public function syncedAt(): ?CarbonImmutable
    {
        $synced = $this->synced();

        return $synced ? CarbonImmutable::parse($synced['synced_at']) : null;
    }

    /**
     * @param  array<int, list<array{0: string, 1: string}>>  $hours
     */
    public function store(array $hours): void
    {
        if (! self::isValidWeek($hours)) {
            throw new \InvalidArgumentException('Invalid opening hours.');
        }

        $data = ['hours' => $hours, 'synced_at' => CarbonImmutable::now('UTC')->toIso8601String()];
        Storage::disk('local')->put(self::FILE, json_encode($data, JSON_PRETTY_PRINT));
        $this->synced = $data;
    }

    /**
     * German display lines; consecutive days with equal hours are grouped:
     * "Montag – Donnerstag: 09:00 – 19:00", "Sonntag: Geschlossen".
     *
     * @return list<string>
     */
    public function germanLines(): array
    {
        $week = $this->weekly();
        $lines = [];
        $groupStart = 1;

        for ($day = 1; $day <= 7; $day++) {
            if ($day < 7 && $week[$day] === $week[$day + 1]) {
                continue;
            }

            $label = $groupStart === $day
                ? self::DAY_NAMES[$day]
                : self::DAY_NAMES[$groupStart].' – '.self::DAY_NAMES[$day];

            $hours = $week[$day] === []
                ? 'Geschlossen'
                : implode(', ', array_map(fn (array $i): string => "{$i[0]} – {$i[1]}", $week[$day]));

            $lines[] = "{$label}: {$hours}";
            $groupStart = $day + 1;
        }

        return $lines;
    }

    /**
     * Keys 1–7, each a sorted, non-overlapping list of HH:MM intervals with open < close.
     */
    public static function isValidWeek(mixed $week): bool
    {
        if (! is_array($week) || array_keys($week) !== range(1, 7)) {
            return false;
        }

        foreach ($week as $intervals) {
            if (! is_array($intervals) || ! array_is_list($intervals)) {
                return false;
            }

            $previousClose = '00:00';

            foreach ($intervals as $interval) {
                if (! is_array($interval) || count($interval) !== 2 || ! array_is_list($interval)) {
                    return false;
                }

                [$open, $close] = $interval;

                foreach ([$open, $close] as $time) {
                    if (! is_string($time) || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
                        return false;
                    }
                }

                if ($open >= $close || $open < $previousClose) {
                    return false;
                }

                $previousClose = $close;
            }
        }

        return true;
    }

    /** @return array{hours: array<int, list<array{0: string, 1: string}>>, synced_at: string}|false */
    private function synced(): array|false
    {
        if ($this->synced !== null) {
            return $this->synced;
        }

        $raw = Storage::disk('local')->get(self::FILE);
        $data = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($data) || ! is_array($data['hours'] ?? null) || ! is_string($data['synced_at'] ?? null)) {
            return $this->synced = false;
        }

        // JSON object keys come back as strings ("1" … "7").
        $hours = [];
        foreach ($data['hours'] as $day => $intervals) {
            $hours[(int) $day] = $intervals;
        }
        ksort($hours);

        if (! self::isValidWeek($hours)) {
            report(new \UnexpectedValueException('Ignoring invalid '.self::FILE.'; using config hours.'));

            return $this->synced = false;
        }

        return $this->synced = ['hours' => $hours, 'synced_at' => $data['synced_at']];
    }
}
