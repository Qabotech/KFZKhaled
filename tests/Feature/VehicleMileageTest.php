<?php

namespace Tests\Feature;

use App\Mail\AppointmentBookedMail;
use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Optional Kilometerstand in the booking form (step 2). */
class VehicleMileageTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-24 08:00', 'Europe/Berlin'));
        config(['shop.booking.slot_step_minutes' => 30]);
        $this->service = Service::factory()->create(['duration_minutes' => 60]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'services' => [$this->service->id],
            'vehicle_plate' => 'ESW-AB 123',
            'vehicle_make' => 'VW',
            'vehicle_model' => 'Golf',
            'starts_at' => '2027-03-29T11:00',
            'customer_name' => 'Max Mustermann',
            'email' => 'max@example.com',
            'phone' => '0176 1234567',
            'notes' => '',
            'privacy' => true,
            'website' => '',
        ], $overrides);
    }

    public function test_mileage_is_optional(): void
    {
        Mail::fake();
        $this->postJson('/api/appointments', $this->payload(['vehicle_mileage' => '']))->assertCreated();
        $this->assertNull(Appointment::sole()->vehicle_mileage);
    }

    public function test_mileage_with_separators_and_km_is_stored_and_shown_everywhere(): void
    {
        Mail::fake();
        config(['shop.notification_email' => 'werkstatt@example.com']);

        $this->postJson('/api/appointments', $this->payload(['vehicle_mileage' => ' 123.456 km ']))->assertCreated();

        $appointment = Appointment::sole();
        $this->assertSame(123456, $appointment->vehicle_mileage);
        $this->assertSame('123.456 km', $appointment->mileageLabel());

        Mail::assertSent(AppointmentBookedMail::class, fn ($m): bool => str_contains($m->render(), '123.456 km'));
        Mail::assertSent(AppointmentNotificationMail::class, fn ($m): bool => str_contains($m->render(), 'Kilometerstand'));

        $this->actingAs(User::factory()->create());
        $this->get('/admin/termine?von=2027-03-29')->assertOk()->assertSee('123.456 km');
    }

    public function test_invalid_mileage_is_rejected_in_german(): void
    {
        $this->postJson('/api/appointments', $this->payload(['vehicle_mileage' => 'etwa 100']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.vehicle_mileage.0', 'Bitte geben Sie den Kilometerstand als ganze Zahl ein (z. B. 123456).');

        $this->postJson('/api/appointments', $this->payload(['vehicle_mileage' => '-5']))
            ->assertJsonPath('errors.vehicle_mileage.0', 'Bitte geben Sie den Kilometerstand als ganze Zahl ein (z. B. 123456).');

        $this->postJson('/api/appointments', $this->payload(['vehicle_mileage' => '2000001']))
            ->assertJsonPath('errors.vehicle_mileage.0', 'Der Kilometerstand darf höchstens 2.000.000 km betragen.');

        $this->assertSame(0, Appointment::count());
    }
}
