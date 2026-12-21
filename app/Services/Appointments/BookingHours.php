<?php

namespace App\Services\Appointments;

use App\Services\OpeningHours\OpeningHours;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * When customers can book online ("Terminzeiten", /admin/terminzeiten).
 *
 * Set in the admin: fixed start times per weekday (e.g. Friday 10:00, 15:00,
 * 18:00), independent of the opening hours. Each booking then blocks its
 * duration from that time. Until set: the opening hours from
 * shop.booking.earliest_time on, on the slot grid (see weekly()).
 * Stored as a small JSON file on the private disk, so no table is needed.
 */
#[Singleton]
final class BookingHours
{
    public const DISK = 'local';

    public const FILE = 'booking-times.json';

    public const MAX_TIMES_PER_DAY = 24;

    /** @var array<int, list<string>>|false|null null = not loaded, false = none stored */
    private array|false|null $stored = null;

    public function __construct(private readonly OpeningHours $openingHours) {}

    /**
     * Start times from the admin: ISO weekday (1 = Monday … 7 = Sunday) =>
     * sorted "HH:MM" list ([] = no online appointments). Null = not set, the
     * default intervals of weekly() apply.
     *
     * @return array<int, list<string>>|null
     */
    public function startTimes(): ?array
    {
        $stored = $this->stored();

        return $stored === false ? null : $stored;
    }

    /**
     * Default when no start times are set: the opening hours from the earliest
     * time on, as [from, until] intervals (OpeningHours::weekly() format).
     *
     * @return array<int, list<array{0: string, 1: string}>>
     */
    public function weekly(): array
    {
        $earliest = (string) config('shop.booking.earliest_time'); // '' = no limit

        return array_map(fn (array $intervals): array => array_values(array_filter(
            array_map(fn (array $i): array => [max($i[0], $earliest), $i[1]], $intervals),
            fn (array $i): bool => $i[0] < $i[1],
        )), $this->openingHours->weekly());
    }

    /**
     * Start times the default offers for a block of $minutes (for the admin
     * form, as a starting point).
     *
     * @return array<int, list<string>>
     */
    public function defaultStartTimes(int $minutes): array
    {
        $toMinutes = fn (string $t): int => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);

        return array_map(function (array $intervals) use ($minutes, $toMinutes): array {
            $times = [];
            foreach ($intervals as [$from, $until]) {
                for ($t = $toMinutes($from); $t + $minutes <= $toMinutes($until); $t += $minutes) {
                    $times[] = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
                }
            }

            return $times;
        }, $this->weekly());
    }

    /** "admin" when start times from the admin are in use, otherwise "default". */
    public function source(): string
    {
        return $this->stored() === false ? 'default' : 'admin';
    }

    /** @param  array<int, list<string>>  $times */
    public function save(array $times): void
    {
        if (! self::isValid($times)) {
            throw new \InvalidArgumentException('Invalid booking times.');
        }

        $path = $this->path();
        File::ensureDirectoryExists(dirname($path));
        // Atomic (temp file + rename): a booking never reads a half-written file.
        File::replace($path, json_encode($times, JSON_THROW_ON_ERROR));

        $this->stored = $times;
    }

    /** Back to the default (opening hours from the earliest time on). */
    public function reset(): void
    {
        File::delete($this->path());
        $this->stored = false;
    }

    /** Seven weekdays, each a strictly ascending list of valid "HH:MM". */
    public static function isValid(mixed $times): bool
    {
        if (! is_array($times) || array_keys($times) !== range(1, 7)) {
            return false;
        }

        foreach ($times as $day) {
            if (! is_array($day) || ! array_is_list($day) || count($day) > self::MAX_TIMES_PER_DAY) {
                return false;
            }
            $previous = null;
            foreach ($day as $time) {
                if (! is_string($time) || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) || ($previous !== null && $time <= $previous)) {
                    return false;
                }
                $previous = $time;
            }
        }

        return true;
    }

    /** @return array<int, list<string>>|false */
    private function stored(): array|false
    {
        if ($this->stored !== null) {
            return $this->stored;
        }

        if (! File::exists($this->path())) {
            return $this->stored = false;
        }

        $decoded = json_decode(File::get($this->path()), true);
        $times = is_array($decoded) ? array_combine(array_map('intval', array_keys($decoded)), array_map(
            fn (mixed $day): mixed => is_array($day) ? array_values($day) : $day,
            $decoded,
        )) : null;
        if (is_array($times)) {
            ksort($times);
        }

        if (! self::isValid($times)) {
            report(new \UnexpectedValueException('Ignoring invalid '.self::FILE.'; using the default booking times.'));

            return $this->stored = false;
        }

        return $this->stored = $times;
    }

    private function path(): string
    {
        return Storage::disk(self::DISK)->path(self::FILE);
    }
}
