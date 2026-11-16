<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAppointmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin'));
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_list_shows_upcoming_open_appointments_in_local_time(): void
    {
        Appointment::factory()->at('2027-03-29 09:00')->create(['vehicle_plate' => 'ESW-AA 1']);
        Appointment::factory()->at('2027-03-18 10:00')->create(['vehicle_plate' => 'ESW-BB 2']);
        Appointment::factory()->at('2027-03-10 10:00')->create(['vehicle_plate' => 'ESW-OLD 1']);
        Appointment::factory()->at('2027-03-19 10:00')->status(AppointmentStatus::Cancelled)->create(['vehicle_plate' => 'ESW-XX 9']);

        $this->get('/admin/termine')
            ->assertOk()
            ->assertSeeInOrder(['ESW-BB 2', 'ESW-AA 1'])
            ->assertSee('09:00–10:00 Uhr')
            ->assertDontSee('ESW-OLD 1')
            ->assertDontSee('ESW-XX 9');

        $this->get('/admin/termine?status=cancelled')->assertSee('ESW-XX 9')->assertDontSee('ESW-AA 1');
        $this->get('/admin/termine?status=all&from=2027-03-01')->assertSee('ESW-OLD 1')->assertSee('ESW-XX 9');
        $this->get('/admin/termine?to=2027-03-18')->assertSee('ESW-BB 2')->assertDontSee('ESW-AA 1');
    }

    public function test_search_by_plate_name_or_reference(): void
    {
        $a = Appointment::factory()->at('2027-03-18 10:00')->create(['customer_name' => 'Erika Muster', 'vehicle_plate' => 'KS-EM 77']);
        Appointment::factory()->at('2027-03-18 12:00')->create(['customer_name' => 'Max Mann', 'vehicle_plate' => 'ESW-MM 1']);

        $this->get('/admin/termine?q=ks-em')->assertSee('Erika Muster')->assertDontSee('Max Mann');
        $this->get('/admin/termine?q=Erika')->assertSee('KS-EM 77')->assertDontSee('ESW-MM 1');
        $this->get('/admin/termine?q='.$a->reference)->assertSee('Erika Muster')->assertDontSee('Max Mann');
    }

    public function test_reset_button_only_shown_when_a_filter_is_active(): void
    {
        $this->get('/admin/termine')->assertOk()->assertDontSee('Filter zurücksetzen');
        // Submitting the defaults (today, open, empty search) is not an active filter.
        $this->get('/admin/termine?from=2027-03-17&to=&status=open&q=')->assertDontSee('Filter zurücksetzen');

        foreach (['from=2027-03-20', 'to=2027-03-30', 'status=all', 'q=ESW'] as $query) {
            $this->get('/admin/termine?'.$query)
                ->assertSee('Filter zurücksetzen')
                ->assertSee('href="'.route('admin.appointments.index').'"', false);
        }
    }

    public function test_date_filters_keep_iso_values_for_the_backend(): void
    {
        $this->get('/admin/termine?from=2027-03-20&to=2027-03-30')
            ->assertSee('type="date" name="from" value="2027-03-20" data-de-date', false)
            ->assertSee('type="date" name="to" value="2027-03-30" data-de-date', false);
    }

    public function test_status_transitions(): void
    {
        $appointment = Appointment::factory()->at('2027-03-18 10:00')->status(AppointmentStatus::Pending)->create();
        $url = "/admin/termine/{$appointment->id}/status";

        $this->from('/admin/termine')->post($url, ['status' => 'confirmed'])
            ->assertRedirect('/admin/termine')
            ->assertSessionHas('status', "Termin {$appointment->reference}: Bestätigt.");
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->fresh()->status);

        $this->post($url, ['status' => 'pending'])->assertSessionHasErrors('status');

        $this->post($url, ['status' => 'cancelled']);
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
        $this->assertNotNull($appointment->fresh()->cancelled_at);

        $this->post($url, ['status' => 'confirmed'])->assertSessionHasErrors(['status' => 'Dieser Statuswechsel ist nicht möglich.']);
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
    }

    public function test_status_change_requires_csrf_token(): void
    {
        $appointment = Appointment::factory()->at('2027-03-18 10:00')->create();

        // Laravel skips CSRF checks in unit tests; turn the check back on via a real-looking request.
        $this->app->instance('env', 'production');
        $this->app['config']->set('app.env', 'production');

        $response = $this->call('POST', "/admin/termine/{$appointment->id}/status", ['status' => 'cancelled']);

        $this->assertSame(419, $response->getStatusCode());
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->fresh()->status);
    }
}
