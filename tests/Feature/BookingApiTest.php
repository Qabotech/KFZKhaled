<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Services\OpeningHours\OpeningHours;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_bootstrap_returns_shop_from_config_and_active_services(): void
    {
        config(['shop.name' => 'Testwerkstatt', 'shop.phone' => '0000 1111']);
        Service::factory()->create(['name' => 'Ölwechsel', 'duration_minutes' => 30, 'price_from' => 49, 'sort_order' => 2]);
        Service::factory()->create(['name' => 'Inspektion', 'price_from' => null, 'sort_order' => 1]);
        Service::factory()->inactive()->create(['name' => 'Alt']);

        $this->getJson('/api/appointments/bootstrap')
            ->assertOk()
            ->assertJsonPath('shop.name', 'Testwerkstatt')
            ->assertJsonPath('shop.phone', '0000 1111')
            ->assertJsonPath('shop.address.zipCity', '37284 Waldkappel')
            ->assertJsonPath('booking.today', '2027-03-17')
            ->assertJsonPath('booking.lastBookableDay', '2027-05-16')
            ->assertJsonCount(2, 'services')
            ->assertJsonPath('services.0.name', 'Inspektion')
            ->assertJsonPath('services.0.priceFrom', null)
            ->assertJsonPath('services.1.priceFrom', 49)
            ->assertJsonPath('turnstile.enabled', false);
    }

    public function test_bootstrap_returns_synced_opening_hours(): void
    {
        $week = array_fill_keys(range(1, 7), [['08:00', '16:00']]);
        app(OpeningHours::class)->store($week);

        $this->getJson('/api/appointments/bootstrap')
            ->assertOk()
            ->assertJsonPath('shop.openingHours.1', [['08:00', '16:00']])
            ->assertJsonPath('shop.openingHours.7', [['08:00', '16:00']]);
    }

    public function test_slots_endpoint(): void
    {
        $service = Service::factory()->create(['duration_minutes' => 60]);
        Appointment::factory()->at('2027-03-18 10:00')->create();

        $response = $this->getJson('/api/appointments/slots?date=2027-03-18&services[]='.$service->id)
            ->assertOk()
            ->assertJsonPath('durationMinutes', 60)
            ->assertJsonPath('slots.0', ['time' => '09:00', 'available' => true]);

        $slots = collect($response->json('slots'))->pluck('available', 'time');
        $this->assertFalse($slots['10:00']);
    }

    public function test_days_endpoint(): void
    {
        $service = Service::factory()->create();

        $this->getJson('/api/appointments/days?month=2027-03&services[]='.$service->id)
            ->assertOk()
            ->assertJsonCount(31, 'days')
            ->assertJsonPath('days.20', ['date' => '2027-03-21', 'bookable' => false]);
    }

    public function test_validation_errors_are_german_json(): void
    {
        $inactive = Service::factory()->inactive()->create();

        $this->get('/api/appointments/slots?date=18.03.2027')
            ->assertUnprocessable()
            ->assertJsonPath('errors.services.0', 'Bitte wählen Sie mindestens eine Leistung aus.')
            ->assertJsonPath('errors.date.0', 'Das Datum muss im Format JJJJ-MM-TT angegeben werden.');

        $this->getJson('/api/appointments/days?month=2027-03&services[]='.$inactive->id)
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['services.0' => ['Eine gewählte Leistung ist nicht mehr verfügbar.']]);
    }

    public function test_api_sets_no_cookies(): void
    {
        $service = Service::factory()->create();

        $response = $this->getJson('/api/appointments/slots?date=2027-03-18&services[]='.$service->id);

        $this->assertSame([], $response->headers->getCookies());
    }
}
