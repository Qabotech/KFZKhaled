<?php

namespace App\Services\Appointments;

use App\Services\OpeningHours\OpeningHours;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Weekly times in which customers can book online ("Terminzeiten").
 *
 * Set in the admin (/admin/terminzeiten) and then independent of the opening
 * hours. Until then: the opening hours, starting at
 * shop.booking.earliest_time at the earliest. Stored as a small JSON file on
 * the private disk, so no table is needed. Same week format as
 * OpeningHours::weekly().
 */
#[Singleton]
final class BookingHours
{
    public const DISK = 'local';

    public const FILE = 'booking-hours.json';

    /** @var array<int, list<array{0: string, 1: string}>>|false|null null = not loaded, false = none stored */
    private array|false|null $stored = null;

    public function __construct(private readonly OpeningHours $openingHours) {}

    /**
     * ISO weekday (1 = Monday … 7 = Sunday) => sorted list of [from, until] (HH:MM).
     *
     * @return array<int, list<array{0: string, 1: string}>>
     */
    public function weekly(): array
    {
        $stored = $this->stored();

        return $stored === false ? $this->default() : $stored;
    }

    /** "admin" when times from the admin are in use, otherwise "default". */
    public function source(): string
    {
        return $this->stored() === false ? 'default' : 'admin';
    }

    /** @param  array<int, list<array{0: string, 1: string}>>  $week */
    public function save(array $week): void
    {
        if (! OpeningHours::isValidWeek($week)) {
            throw new \InvalidArgumentException('Invalid booking hours.');
        }

        $path = $this->path();
        File::ensureDirectoryExists(dirname($path));
        // Atomic (temp file + rename): a booking never reads a half-written file.
        File::replace($path, json_encode($week, JSON_THROW_ON_ERROR));

        $this->stored = $week;
    }

    /** Back to the default (opening hours from the earliest time on). */
    public function reset(): void
    {
        File::delete($this->path());
        $this->stored = false;
    }

    /** @return array<int, list<array{0: string, 1: string}>> */
    private function default(): array
    {
        $earliest = (string) config('shop.booking.earliest_time'); // '' = no limit

        return array_map(fn (array $intervals): array => array_values(array_filter(
            array_map(fn (array $i): array => [max($i[0], $earliest), $i[1]], $intervals),
            fn (array $i): bool => $i[0] < $i[1],
        )), $this->openingHours->weekly());
    }

    /** @return array<int, list<array{0: string, 1: string}>>|false */
    private function stored(): array|false
    {
        if ($this->stored !== null) {
            return $this->stored;
        }

        if (! File::exists($this->path())) {
            return $this->stored = false;
        }

        $week = json_decode(File::get($this->path()), true);

        if (! OpeningHours::isValidWeek($week)) {
            report(new \UnexpectedValueException('Ignoring invalid '.self::FILE.'; using the default booking hours.'));

            return $this->stored = false;
        }

        return $this->stored = $week;
    }

    private function path(): string
    {
        return Storage::disk(self::DISK)->path(self::FILE);
    }
}
