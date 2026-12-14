<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStatisticsTest extends TestCase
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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin/statistik')->assertRedirect(route('admin.login'));
    }

    public function test_shows_key_figures(): void
    {
        $this->actingAs(User::factory()->create());

        $oil = Service::query()->create(['name' => 'Ölwechsel', 'duration_minutes' => 30, 'active' => true, 'sort_order' => 1]);

        // Same customer twice (different case) → one returning customer.
        $done = Appointment::factory()->at('2027-03-02 10:00')->status(AppointmentStatus::Completed)->create(['email' => 'stamm@example.com']);
        $done->services()->attach($oil, ['duration_minutes' => 30, 'price_from' => null]);
        Appointment::factory()->at('2027-02-10 10:00')->status(AppointmentStatus::Completed)->create(['email' => 'Stamm@Example.com']);
        Appointment::factory()->at('2027-03-20 10:00')->status(AppointmentStatus::Confirmed)->create(['email' => 'neu@example.com']);
        Appointment::factory()->at('2027-03-21 10:00')->status(AppointmentStatus::Pending)->create(['email' => 'neu2@example.com']);
        Appointment::factory()->at('2027-03-05 10:00')->status(AppointmentStatus::Cancelled)->create(['email' => 'weg@example.com']);

        Customer::query()->create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'geheim12345'])
            ->forceFill(['email_verified_at' => now()])->save();
        Customer::query()->create(['name' => 'B', 'email' => 'b@example.com', 'password' => 'geheim12345']);

        $response = $this->get('/admin/statistik')->assertOk()->assertSee('Statistik');

        $s = $response->viewData('appointments');
        $this->assertSame(5, $s['total']);
        $this->assertSame(2, $s['byStatus']['completed']);
        $this->assertSame(1, $s['byStatus']['cancelled']);
        $this->assertSame(2, $s['upcoming']);
        $this->assertSame(1, $s['doneThisMonth']);
        $this->assertEquals(20, $s['cancelRate']);
        $this->assertSame(3, $s['distinctCustomers']);
        $this->assertSame(1, $s['returning']);

        $this->assertSame(['total' => 2, 'verified' => 1, 'new30' => 2], $response->viewData('customers'));

        $months = $response->viewData('months');
        $this->assertCount(12, $months);
        $this->assertSame(['label' => 'März 2027', 'booked' => 4, 'completed' => 1, 'cancelled' => 1], $months[0]);
        $this->assertSame(1, $months[1]['booked']);

        $this->assertSame(['Ölwechsel'], $response->viewData('services')->pluck('name')->all());
        $response->assertSee('Ölwechsel');
    }

    public function test_empty_state(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/statistik')->assertOk()
            ->assertSee('Noch keine bestätigten oder erledigten Termine.')
            ->assertSee('–');
    }

    public function test_nav_links_to_statistics(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/termine')->assertSee(route('admin.statistics'));
    }
}
