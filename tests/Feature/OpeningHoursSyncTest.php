<?php

namespace Tests\Feature;

use App\Services\OpeningHours\GooglePlacesClient;
use App\Services\OpeningHours\OpeningHours;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpeningHoursSyncTest extends TestCase
{
    private const PLACE_URL = GooglePlacesClient::BASE_URL.'/places/test-place-id';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'services.google_places.key' => 'test-key',
            'services.google_places.place_id' => 'test-place-id',
        ]);
    }

    /** Mon–Fri 08:00–17:00, weekend closed. */
    private function googleHours(): array
    {
        return ['regularOpeningHours' => ['periods' => array_map(fn (int $day): array => [
            'open' => ['day' => $day, 'hour' => 8, 'minute' => 0],
            'close' => ['day' => $day, 'hour' => 17, 'minute' => 0],
        ], range(1, 5))]];
    }

    public function test_sync_stores_google_hours_and_sends_key_and_field_mask(): void
    {
        Http::fake([self::PLACE_URL => Http::response($this->googleHours())]);

        $this->artisan('opening-hours:sync')
            ->expectsOutputToContain('geändert')
            ->expectsOutputToContain('übernommen')
            ->assertSuccessful();

        $hours = new OpeningHours;
        $this->assertSame('google', $hours->source());
        $this->assertSame([['08:00', '17:00']], $hours->weekly()[1]);
        $this->assertSame([], $hours->weekly()[6]);

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Goog-Api-Key', 'test-key')
            && $request->hasHeader('X-Goog-FieldMask', 'regularOpeningHours'));
    }

    public function test_dry_run_saves_nothing(): void
    {
        Http::fake([self::PLACE_URL => Http::response($this->googleHours())]);

        $this->artisan('opening-hours:sync --dry-run')->expectsOutputToContain('Probelauf')->assertSuccessful();

        $this->assertSame('config', (new OpeningHours)->source());
    }

    public function test_google_error_keeps_the_previous_hours(): void
    {
        $previous = array_fill_keys(range(1, 7), [['10:00', '11:00']]);
        app(OpeningHours::class)->store($previous);
        Http::fake([self::PLACE_URL => Http::response(['error' => ['message' => 'API key not valid']], 400)]);

        $this->artisan('opening-hours:sync')->expectsOutputToContain('API key not valid')->assertFailed();

        $this->assertSame($previous, (new OpeningHours)->weekly());
    }

    public function test_unusable_hours_are_not_stored(): void
    {
        Http::fake([self::PLACE_URL => Http::response(['regularOpeningHours' => ['periods' => [
            ['open' => ['day' => 0, 'hour' => 0, 'minute' => 0]], // open 24/7
        ]]])]);

        $this->artisan('opening-hours:sync')->assertFailed();

        $this->assertSame('config', (new OpeningHours)->source());
    }

    public function test_missing_key_or_place_id_fails_without_a_request(): void
    {
        config(['services.google_places.key' => null]);
        $this->artisan('opening-hours:sync')->expectsOutputToContain('GOOGLE_PLACES_API_KEY')->assertFailed();

        config(['services.google_places.key' => 'test-key', 'services.google_places.place_id' => null]);
        $this->artisan('opening-hours:sync')->expectsOutputToContain('GOOGLE_PLACE_ID')->assertFailed();

        Http::assertNothingSent();
    }

    public function test_find_prints_place_ids(): void
    {
        Http::fake([GooglePlacesClient::BASE_URL.'/places:searchText' => Http::response(['places' => [[
            'id' => 'ChIJabc123',
            'displayName' => ['text' => 'Kfz-Meisterbetrieb Khaled'],
            'formattedAddress' => 'Landstraße 54, 37284 Waldkappel',
        ]]])]);

        $this->artisan('opening-hours:sync --find')->expectsOutputToContain('ChIJabc123')->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => str_contains($request['textQuery'], 'Waldkappel'));
    }
}
