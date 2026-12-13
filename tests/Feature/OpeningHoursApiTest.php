<?php

namespace Tests\Feature;

use App\Services\OpeningHours\OpeningHours;
use Tests\TestCase;

class OpeningHoursApiTest extends TestCase
{
    public function test_returns_config_hours_before_any_sync(): void
    {
        $this->getJson('/api/opening-hours')
            ->assertOk()
            ->assertJsonPath('source', 'config')
            ->assertJsonPath('syncedAt', null)
            ->assertJsonPath('lines.0', 'Montag – Donnerstag: 09:00 – 19:00')
            ->assertHeader('Cache-Control', 'max-age=3600, public')
            ->assertCookieMissing('laravel_session');
    }

    public function test_returns_synced_hours(): void
    {
        $week = array_fill_keys(range(1, 6), [['08:00', '18:00']]) + [7 => []];
        app(OpeningHours::class)->store($week);

        $this->getJson('/api/opening-hours')
            ->assertOk()
            ->assertJsonPath('source', 'google')
            ->assertJsonPath('lines', ['Montag – Samstag: 08:00 – 18:00', 'Sonntag: Geschlossen']);

        $this->assertNotNull($this->getJson('/api/opening-hours')->json('syncedAt'));
    }

    public function test_static_fallback_text_matches_the_config_hours(): void
    {
        // resources/js/data/business.ts is shown until the API answers; keep it in step.
        $source = file_get_contents(resource_path('js/data/business.ts'));

        foreach (app(OpeningHours::class)->germanLines() as $line) {
            $this->assertStringContainsString("'{$line}'", $source);
        }
    }
}
