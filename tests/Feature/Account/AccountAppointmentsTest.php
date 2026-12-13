<?php

namespace Tests\Feature\Account;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountAppointmentsTest extends TestCase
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

    public function test_unconfirmed_accounts_get_403(): void
    {
        $customer = Customer::factory()->unverified()->create(['email' => 'max@example.com']);
        Appointment::factory()->create(['email' => 'max@example.com']);

        $this->actingAs($customer, 'customer')
            ->getJson('/konto/api/termine')
            ->assertForbidden()
            ->assertJsonPath('message', 'Bitte bestätigen Sie zuerst Ihre E-Mail-Adresse.');
    }

    public function test_lists_only_own_appointments_with_cancel_links(): void
    {
        $customer = Customer::factory()->create(['email' => 'max@example.com']);
        $service = Service::factory()->create(['name' => 'Ölwechsel']);

        $upcoming = Appointment::factory()->at('2027-03-20 10:00')->create(['email' => 'MAX@example.com']);
        $upcoming->services()->attach($service, ['duration_minutes' => 60, 'price_from' => null]);
        $past = Appointment::factory()->at('2027-03-01 10:00')->status(AppointmentStatus::Completed)->create(['email' => 'max@example.com']);
        Appointment::factory()->at('2027-03-21 10:00')->create(['email' => 'other@example.com']);

        $response = $this->actingAs($customer, 'customer')->getJson('/konto/api/termine')->assertOk();

        $response->assertJsonCount(2, 'appointments')
            ->assertJsonPath('appointments.0.reference', $upcoming->reference)
            ->assertJsonPath('appointments.0.services', ['Ölwechsel'])
            ->assertJsonPath('appointments.0.cancellable', true)
            ->assertJsonPath('appointments.0.cancelUrl', "/termin/{$upcoming->cancellation_token}/stornieren")
            ->assertJsonPath('appointments.0.vehicle', 'ESW-AB 123 · VW Golf')
            ->assertJsonPath('appointments.1.reference', $past->reference)
            ->assertJsonPath('appointments.1.cancellable', false)
            ->assertJsonPath('appointments.1.cancelUrl', null)
            ->assertJsonMissingPath('appointments.0.email')
            ->assertJsonMissingPath('appointments.0.cancellation_token');
    }
}
