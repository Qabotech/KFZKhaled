<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CancelAppointmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function appointment(array $attributes = []): Appointment
    {
        $appointment = Appointment::factory()->at('2027-03-18 10:00')->create($attributes);
        $appointment->services()->attach(Service::factory()->create(['name' => 'Ölwechsel']), ['duration_minutes' => 60]);

        return $appointment;
    }

    public function test_wizard_and_cancel_pages_render_the_spa_shell(): void
    {
        $this->get('/termin')
            ->assertOk()
            ->assertSee('<title>Termin vereinbaren - Kfz Meisterbetrieb Khaled</title>', false)
            ->assertSee('<link rel="canonical" href="https://kfzmeisterkhaled.de/termin">', false)
            ->assertSee('data-page="termin"', false);

        $this->get('/termin/'.Str::uuid().'/stornieren')
            ->assertOk()
            ->assertSee('<title>Termin stornieren - Kfz Meisterbetrieb Khaled</title>', false)
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertDontSee('rel="canonical"', false)
            ->assertSee('data-page="terminStornieren"', false);

        $this->get('/termin/not-a-uuid/stornieren')->assertNotFound();
    }

    public function test_booking_pages_make_no_google_fonts_request(): void
    {
        foreach (['/termin', '/termin/'.Str::uuid().'/stornieren'] as $uri) {
            $this->get($uri)->assertOk()->assertDontSee('fonts.googleapis.com', false);
        }

        // Since all fonts are self-hosted, no page makes a Google request.
        $this->get('/impressum')->assertDontSee('fonts.googleapis.com', false);
    }

    public function test_public_pages_still_set_no_cookies(): void
    {
        foreach (['/', '/termin', '/termin/'.Str::uuid().'/stornieren'] as $uri) {
            $this->assertSame([], $this->get($uri)->headers->getCookies(), $uri);
        }
    }

    public function test_lookup_returns_recap_without_personal_data(): void
    {
        $appointment = $this->appointment();

        $response = $this->getJson('/api/appointments/by-token/'.$appointment->cancellation_token)
            ->assertOk()
            ->assertJsonPath('reference', $appointment->reference)
            ->assertJsonPath('startsAt', '2027-03-18T10:00:00+01:00')
            ->assertJsonPath('services', ['Ölwechsel'])
            ->assertJsonPath('cancellable', true);

        $this->assertStringNotContainsString($appointment->email, $response->getContent());
        $this->assertStringNotContainsString($appointment->customer_name, $response->getContent());

        $this->getJson('/api/appointments/by-token/'.Str::uuid())->assertNotFound();
    }

    public function test_customer_can_cancel_and_the_slot_becomes_free(): void
    {
        $appointment = $this->appointment();
        $service = $appointment->services->first();

        $this->postJson('/termin/'.$appointment->cancellation_token.'/stornieren')
            ->assertOk()
            ->assertJsonPath('status', 'cancelled')
            ->assertJsonPath('cancellable', false);

        $appointment->refresh();
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->status);
        $this->assertNotNull($appointment->cancelled_at);

        $slots = collect($this->getJson('/api/appointments/slots?date=2027-03-18&services[]='.$service->id)->json('slots'));
        $this->assertTrue($slots->firstWhere('time', '10:00')['available']);
    }

    public function test_cancelling_twice_or_too_late_is_refused(): void
    {
        $appointment = $this->appointment();
        $url = '/termin/'.$appointment->cancellation_token.'/stornieren';

        $this->postJson($url)->assertOk();
        $this->postJson($url)->assertStatus(409)->assertJsonPath('message', 'Dieser Termin wurde bereits storniert.');

        $past = $this->appointment(['starts_at' => now()->subHour(), 'ends_at' => now()]);
        $this->postJson('/termin/'.$past->cancellation_token.'/stornieren')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Dieser Termin kann online nicht mehr storniert werden. Bitte rufen Sie uns an: 0176 23393002');
        $this->assertSame(AppointmentStatus::Confirmed, $past->fresh()->status);

        $completed = $this->appointment(['status' => AppointmentStatus::Completed]);
        $this->postJson('/termin/'.$completed->cancellation_token.'/stornieren')->assertStatus(409);
    }

    public function test_unknown_token_is_not_found_and_form_post_redirects(): void
    {
        $this->postJson('/termin/'.Str::uuid().'/stornieren')->assertNotFound();

        $appointment = $this->appointment();
        $this->post('/termin/'.$appointment->cancellation_token.'/stornieren')
            ->assertRedirect('/termin/'.$appointment->cancellation_token.'/stornieren');
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
    }
}
