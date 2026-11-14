<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Rules\Turnstile;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin'));
        $this->service = Service::factory()->create();
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'services' => [$this->service->id],
            'vehicle_plate' => 'ESW-AB 123',
            'vehicle_make' => 'VW',
            'starts_at' => '2027-03-18T10:00',
            'customer_name' => 'Max',
            'email' => 'max@example.com',
            'phone' => '0176 1234567',
            'privacy' => true,
        ], $extra);
    }

    public function test_disabled_by_default_and_makes_no_request(): void
    {
        $this->postJson('/api/appointments', $this->payload())->assertCreated();

        Http::assertNothingSent();
        $this->getJson('/api/appointments/bootstrap')->assertJsonPath('turnstile', ['enabled' => false, 'siteKey' => null]);
    }

    public function test_when_enabled_token_is_required_and_verified(): void
    {
        config(['shop.turnstile.enabled' => true, 'services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret']);

        $this->getJson('/api/appointments/bootstrap')->assertJsonPath('turnstile', ['enabled' => true, 'siteKey' => 'site-key']);

        $this->postJson('/api/appointments', $this->payload())
            ->assertUnprocessable()
            ->assertJsonPath('errors.turnstile_token.0', 'Bitte bestätigen Sie die Sicherheitsprüfung.');

        Http::fake([Turnstile::VERIFY_URL => Http::sequence()
            ->push(['success' => false])
            ->push(['success' => true])]);

        $this->postJson('/api/appointments', $this->payload(['turnstile_token' => 'bad']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.turnstile_token.0', 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuchen Sie es erneut.');
        $this->assertSame(0, Appointment::count());

        $this->postJson('/api/appointments', $this->payload(['turnstile_token' => 'good']))->assertCreated();

        Http::assertSent(fn (Request $request): bool => $request->url() === Turnstile::VERIFY_URL
            && $request['secret'] === 'secret'
            && $request['response'] === 'good');
    }
}
