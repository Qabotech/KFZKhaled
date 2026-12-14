<?php

namespace App\Services\OpeningHours;

use App\Models\OpeningHour;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Single source of the shop's weekly opening hours.
 *
 * Hours set in the admin (/admin/oeffnungszeiten, table opening_hours) win;
 * until then, or if the table is missing (deploy before migrate),
 * config('shop.opening_hours') is used. Bound as a singleton, so the table
 * is read at most once per request.
 */
final class OpeningHours
{
    public const DAY_NAMES = [
        1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag',
        5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag',
    ];

    /** @var array<int, list<array{0: string, 1: string}>>|false|null null = not loaded, false = none stored */
    private array|false|null $stored = null;

    /**
     * ISO weekday (1 = Monday … 7 = Sunday) => sorted list of [open, close] (HH:MM).
     *
     * @return array<int, list<array{0: string, 1: string}>>
     */
    public function weekly(): array
    {
        return $this->stored() ?: config('shop.opening_hours');
    }

    /** "admin" when hours from the admin are in use, otherwise "config". */
    public function source(): string
    {
        return $this->stored() ? 'admin' : 'config';
    }

    /**
     * Replaces the stored week.
     *
     * @param  array<int, list<array{0: string, 1: string}>>  $week
     */
    public function save(array $week): void
    {
        if (! self::isValidWeek($week)) {
            throw new \InvalidArgumentException('Invalid opening hours.');
        }

        DB::transaction(function () use ($week): void {
            OpeningHour::query()->delete();

            foreach ($week as $weekday => $intervals) {
                if ($intervals === []) {
                    OpeningHour::create(['weekday' => $weekday, 'opens_at' => null, 'closes_at' => null]);
                }

                foreach ($intervals as [$open, $close]) {
                    OpeningHour::create(['weekday' => $weekday, 'opens_at' => $open, 'closes_at' => $close]);
                }
            }
        });

        $this->stored = $week;
    }

    /** Back to config('shop.opening_hours'). */
    public function reset(): void
    {
        OpeningHour::query()->delete();
        $this->stored = false;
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

    /** @return array<int, list<array{0: string, 1: string}>>|false */
    private function stored(): array|false
    {
        if ($this->stored !== null) {
            return $this->stored;
        }

        try {
            $rows = OpeningHour::query()->orderBy('weekday')->orderBy('opens_at')->get();
        } catch (QueryException $e) {
            // Table not migrated yet: keep the site and booking working on config hours.
            report($e);

            return $this->stored = false;
        }

        if ($rows->isEmpty()) {
            return $this->stored = false;
        }

        $week = array_fill_keys(range(1, 7), []);
        foreach ($rows as $row) {
            if ($row->opens_at !== null && $row->closes_at !== null) {
                $week[$row->weekday][] = [$row->opens_at, $row->closes_at];
            }
        }

        if (! self::isValidWeek($week)) {
            report(new \UnexpectedValueException('Ignoring invalid opening_hours rows; using config hours.'));

            return $this->stored = false;
        }

        return $this->stored = $week;
    }
}
