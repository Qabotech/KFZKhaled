<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAppointmentTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin'));
        $this->service = Service::factory()->create(['name' => 'Ölwechsel', 'duration_minutes' => 45, 'price_from' => 49]);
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
            'vehicle_plate' => 'esw ab 123',
            'vehicle_make' => 'VW',
            'vehicle_model' => 'Golf',
            'starts_at' => '2027-03-29T09:00', // Monday after the spring DST switch
            'customer_name' => ' Max Mustermann ',
            'email' => 'max@example.com',
            'phone' => '0176 1234567',
            'notes' => '',
            'privacy' => true,
            'website' => '',
        ], $overrides);
    }

    public function test_books_appointment_in_utc_with_snapshots(): void
    {
        $response = $this->postJson('/api/appointments', $this->payload())
            ->assertCreated()
            ->assertJsonPath('status', 'confirmed')
            ->assertJsonPath('startsAt', '2027-03-29T09:00:00+02:00')
            ->assertJsonPath('endsAt', '2027-03-29T10:00:00+02:00') // 45 min rounded to the 30-min grid
            ->assertJsonPath('vehiclePlate', 'ESW-AB 123')
            ->assertJsonPath('services', ['Ölwechsel']);

        $appointment = Appointment::sole();
        $this->assertSame('2027-03-29 07:00:00', $appointment->getRawOriginal('starts_at'));
        $this->assertSame('Max Mustermann', $appointment->customer_name);
        $this->assertNull($appointment->notes);
        $this->assertSame($appointment->cancellation_token, $response->json('cancellationToken'));
        $this->assertSame(sprintf('KH-2027-%06d', $appointment->id), $response->json('reference'));
        $this->assertSame(hash_hmac('sha256', '127.0.0.1', config('app.key')), $appointment->ip_hash);
        $this->assertSame(45, $appointment->services->first()->pivot->duration_minutes);
        $this->assertEquals(49.0, (float) $appointment->services->first()->pivot->price_from);
    }

    public function test_pending_status_when_auto_confirm_is_off(): void
    {
        config(['shop.booking.auto_confirm' => false]);

        $this->postJson('/api/appointments', $this->payload())->assertCreated();

        $this->assertSame(AppointmentStatus::Pending, Appointment::sole()->status);
    }

    public function test_validation_messages_are_german(): void
    {
        $this->postJson('/api/appointments', $this->payload([
            'services' => [],
            'vehicle_plate' => 'ESW-AB 0123',
            'vehicle_make' => '',
            'starts_at' => '29.03.2027 09:00',
            'email' => 'kein-email',
            'phone' => 'abc',
            'privacy' => false,
            'notes' => str_repeat('x', 1001),
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.services.0', 'Bitte wählen Sie mindestens eine Leistung aus.')
            ->assertJsonPath('errors.vehicle_plate.0', 'Bitte geben Sie ein gültiges deutsches Kennzeichen ein (z. B. ESW-AB 123).')
            ->assertJsonPath('errors.vehicle_make.0', 'Bitte geben Sie die Fahrzeugmarke ein.')
            ->assertJsonPath('errors.starts_at.0', 'Der gewählte Termin ist ungültig.')
            ->assertJsonPath('errors.email.0', 'Bitte geben Sie eine gültige E-Mail-Adresse ein.')
            ->assertJsonPath('errors.phone.0', 'Bitte geben Sie eine gültige Telefonnummer ein.')
            ->assertJsonPath('errors.privacy.0', 'Bitte stimmen Sie der Datenschutzerklärung zu.')
            ->assertJsonPath('errors.notes.0', 'Anmerkungen darf höchstens 1000 Zeichen lang sein.');

        $this->assertSame(0, Appointment::count());
    }

    public function test_taken_slot_returns_conflict(): void
    {
        Appointment::factory()->at('2027-03-29 09:30', 60)->create();

        $this->postJson('/api/appointments', $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('message', 'Dieser Termin ist leider nicht mehr verfügbar. Bitte wählen Sie eine andere Uhrzeit.');

        $this->assertSame(1, Appointment::count());
    }

    public function test_slots_outside_the_grid_or_opening_hours_are_rejected(): void
    {
        foreach (['2027-03-28T10:00', '2027-03-29T09:10', '2027-03-26T12:00', '2027-03-16T10:00', '2027-03-17T09:00'] as $start) {
            // Sunday, off-grid, across Friday lunch break, past day, inside lead time
            $this->postJson('/api/appointments', $this->payload(['starts_at' => $start]))->assertStatus(409);
        }

        $this->assertSame(0, Appointment::count());
    }

    public function test_second_booking_for_the_same_slot_fails(): void
    {
        $this->postJson('/api/appointments', $this->payload())->assertCreated();
        $this->postJson('/api/appointments', $this->payload(['email' => 'other@example.com']))->assertStatus(409);

        $this->assertSame(1, Appointment::count());
    }

    public function test_honeypot_fakes_success_without_storing(): void
    {
        $this->postJson('/api/appointments', $this->payload(['website' => 'http://spam.example']))
            ->assertCreated()
            ->assertJsonStructure(['reference'])
            ->assertJsonMissingPath('cancellationToken');

        $this->assertSame(0, Appointment::count());
    }

    public function test_browsing_slots_does_not_use_up_the_booking_limit(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->getJson('/api/appointments/slots?date=2027-03-29&services[]='.$this->service->id)->assertOk();
        }

        $this->postJson('/api/appointments', $this->payload())->assertCreated();
    }

    public function test_post_is_rate_limited_to_five_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/appointments', $this->payload(['privacy' => false]))->assertUnprocessable();
        }

        $this->postJson('/api/appointments', $this->payload())->assertTooManyRequests();
    }
}
