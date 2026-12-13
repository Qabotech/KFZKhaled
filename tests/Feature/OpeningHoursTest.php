<?php

namespace Tests\Feature;

use App\Services\OpeningHours\GooglePlacesClient;
use App\Services\OpeningHours\GooglePlacesException;
use App\Services\OpeningHours\OpeningHours;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OpeningHoursTest extends TestCase
{
    /** @return array<string, array<string, int>> */
    private static function period(int $day, string $open, string $close, ?int $closeDay = null): array
    {
        [$oh, $om] = array_map('intval', explode(':', $open));
        [$ch, $cm] = array_map('intval', explode(':', $close));

        return [
            'open' => ['day' => $day, 'hour' => $oh, 'minute' => $om],
            'close' => ['day' => $closeDay ?? $day, 'hour' => $ch, 'minute' => $cm],
        ];
    }

    public function test_google_periods_map_to_iso_weekdays_sorted(): void
    {
        $week = GooglePlacesClient::mapPeriods([
            self::period(5, '15:00', '19:00'), // Friday afternoon listed first
            self::period(5, '09:00', '12:30'),
            self::period(1, '09:00', '19:00'),
            self::period(0, '10:00', '14:00'), // Google day 0 = Sunday
        ]);

        $this->assertSame([['09:00', '19:00']], $week[1]);
        $this->assertSame([['09:00', '12:30'], ['15:00', '19:00']], $week[5]);
        $this->assertSame([['10:00', '14:00']], $week[7]);
        $this->assertSame([], $week[6]);
        $this->assertSame(range(1, 7), array_keys($week));
    }

    public function test_periods_across_midnight_are_rejected(): void
    {
        $this->expectException(GooglePlacesException::class);
        GooglePlacesClient::mapPeriods([self::period(1, '20:00', '02:00', 2)]);
    }

    public function test_open_24_hours_is_rejected(): void
    {
        $this->expectException(GooglePlacesException::class);
        GooglePlacesClient::mapPeriods([['open' => ['day' => 0, 'hour' => 0, 'minute' => 0]]]);
    }

    public function test_overlapping_periods_are_rejected(): void
    {
        $this->expectException(GooglePlacesException::class);
        GooglePlacesClient::mapPeriods([self::period(1, '09:00', '13:00'), self::period(1, '12:00', '18:00')]);
    }

    public function test_config_hours_are_used_until_hours_are_synced(): void
    {
        $hours = app(OpeningHours::class);

        $this->assertSame('config', $hours->source());
        $this->assertNull($hours->syncedAt());
        $this->assertSame(config('shop.opening_hours'), $hours->weekly());
    }

    public function test_stored_hours_win_and_survive_a_new_instance(): void
    {
        $week = array_fill_keys(range(1, 7), [['08:00', '17:00']]);
        app(OpeningHours::class)->store($week);

        $fresh = new OpeningHours;
        $this->assertSame('google', $fresh->source());
        $this->assertSame($week, $fresh->weekly());
        $this->assertNotNull($fresh->syncedAt());
    }

    public function test_a_corrupt_file_falls_back_to_config(): void
    {
        Storage::disk('local')->put(OpeningHours::FILE, json_encode([
            'hours' => [1 => [['19:00', '09:00']]],
            'synced_at' => '2027-01-01T00:00:00+00:00',
        ]));

        $hours = new OpeningHours;
        $this->assertSame('config', $hours->source());
        $this->assertSame(config('shop.opening_hours'), $hours->weekly());
    }

    public function test_german_lines_group_consecutive_equal_days(): void
    {
        // config/shop.php: Mo–Do 09–19, Fr split, Sa 10–19, So closed.
        $this->assertSame([
            'Montag – Donnerstag: 09:00 – 19:00',
            'Freitag: 09:00 – 12:30, 15:00 – 19:00',
            'Samstag: 10:00 – 19:00',
            'Sonntag: Geschlossen',
        ], app(OpeningHours::class)->germanLines());
    }

    public function test_german_lines_for_a_uniform_week(): void
    {
        app(OpeningHours::class)->store(array_fill_keys(range(1, 7), []));

        $this->assertSame(['Montag – Sonntag: Geschlossen'], app(OpeningHours::class)->germanLines());
    }
}
