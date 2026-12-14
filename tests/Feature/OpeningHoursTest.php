<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\OpeningHour;
use App\Models\Service;
use App\Models\User;
use App\Services\OpeningHours\OpeningHours;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Opening hours edited in /admin/oeffnungszeiten (table opening_hours). */
class OpeningHoursTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin')); // Wednesday
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** Form payload: every day open 08:00–16:00 unless overridden. */
    private function form(array $overrides = []): array
    {
        $days = [];
        foreach (range(1, 7) as $day) {
            $days[$day] = ['closed' => '0', 'ranges' => [['open' => '08:00', 'close' => '16:00'], ['open' => '', 'close' => '']]];
        }

        return ['days' => array_replace($days, $overrides)];
    }

    private function hours(): OpeningHours
    {
        $this->app->forgetInstance(OpeningHours::class);

        return app(OpeningHours::class);
    }

    public function test_config_hours_are_used_until_saved_in_the_admin(): void
    {
        $hours = $this->hours();

        $this->assertSame('config', $hours->source());
        $this->assertSame(config('shop.opening_hours'), $hours->weekly());
        $this->assertSame([
            'Montag – Donnerstag: 09:00 – 19:00',
            'Freitag: 09:00 – 12:30, 15:00 – 19:00',
            'Samstag: 10:00 – 19:00',
            'Sonntag: Geschlossen',
        ], $hours->germanLines());
    }

    public function test_missing_table_falls_back_to_config(): void
    {
        Schema::drop('opening_hours');

        $this->assertSame(config('shop.opening_hours'), $this->hours()->weekly());
    }

    public function test_admin_pages_require_login(): void
    {
        $this->get('/admin/oeffnungszeiten')->assertRedirect('/admin/login');
        $this->put('/admin/oeffnungszeiten', $this->form())->assertRedirect('/admin/login');
        $this->assertSame(0, OpeningHour::count());
    }

    public function test_admin_edits_hours_including_closed_days_and_a_lunch_break(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/oeffnungszeiten')->assertOk()->assertSee('Öffnungszeiten')->assertSee('value="12:30"', false);

        $this->put('/admin/oeffnungszeiten', $this->form([
            5 => ['closed' => '0', 'ranges' => [['open' => '08:00', 'close' => '12:00'], ['open' => '13:00', 'close' => '16:00']]],
            6 => ['closed' => '1', 'ranges' => [['open' => '08:00', 'close' => '16:00']]], // times ignored
            7 => ['closed' => '1', 'ranges' => [['open' => '', 'close' => '']]],
        ]))->assertRedirect('/admin/oeffnungszeiten')->assertSessionHas('status', 'Öffnungszeiten gespeichert.');

        $hours = $this->hours();
        $this->assertSame('admin', $hours->source());
        $this->assertSame([['08:00', '12:00'], ['13:00', '16:00']], $hours->weekly()[5]);
        $this->assertSame([], $hours->weekly()[6]);
        $this->assertSame([
            'Montag – Donnerstag: 08:00 – 16:00',
            'Freitag: 08:00 – 12:00, 13:00 – 16:00',
            'Samstag – Sonntag: Geschlossen',
        ], $hours->germanLines());

        $this->getJson('/api/opening-hours')->assertOk()->assertJsonPath('lines.2', 'Samstag – Sonntag: Geschlossen');
    }

    public function test_a_week_closed_on_every_day_is_kept(): void
    {
        $this->actingAs(User::factory()->create());
        $closed = array_fill_keys(range(1, 7), ['closed' => '1']);

        $this->put('/admin/oeffnungszeiten', ['days' => $closed])->assertSessionHasNoErrors();

        $this->assertSame(array_fill_keys(range(1, 7), []), $this->hours()->weekly());
    }

    public function test_invalid_input_is_rejected_in_german(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/admin/oeffnungszeiten', $this->form([
            1 => ['closed' => '0', 'ranges' => [['open' => '16:00', 'close' => '08:00']]],
            2 => ['closed' => '0', 'ranges' => [['open' => '08:00', 'close' => '']]],
            3 => ['closed' => '0', 'ranges' => [['open' => '08:00', 'close' => '12:00'], ['open' => '11:00', 'close' => '16:00']]],
            4 => ['closed' => '0', 'ranges' => [['open' => '', 'close' => '']]],
        ]))->assertSessionHasErrors([
            'days.1.ranges.0' => 'Montag: Das Ende muss nach dem Beginn liegen.',
            'days.2.ranges.0' => 'Dienstag: Bitte Beginn und Ende angeben.',
            'days.3.ranges.1' => 'Mittwoch: Der zweite Zeitraum muss nach dem ersten beginnen.',
            'days.4' => 'Donnerstag: Bitte Öffnungszeiten eintragen oder „Geschlossen“ wählen.',
        ]);

        $this->put('/admin/oeffnungszeiten', $this->form([1 => ['closed' => '0', 'ranges' => [['open' => '8 Uhr', 'close' => '16:00']]]]))
            ->assertSessionHasErrors(['days.1.ranges.0.open' => 'Bitte eine Uhrzeit im Format HH:MM angeben.']);

        $this->assertSame(0, OpeningHour::count());
    }

    public function test_booking_slots_follow_the_new_hours(): void
    {
        $this->actingAs(User::factory()->create());
        $service = Service::factory()->create(['duration_minutes' => 60]);

        $this->put('/admin/oeffnungszeiten', $this->form([
            4 => ['closed' => '0', 'ranges' => [['open' => '07:00', 'close' => '09:00']]],
        ]))->assertSessionHasNoErrors();
        $this->app->forgetInstance(OpeningHours::class);

        $slots = $this->getJson('/api/appointments/slots?date=2027-03-18&services[]='.$service->id) // Thursday
            ->assertOk()->json('slots');

        $this->assertSame(['07:00', '07:30', '08:00'], array_column($slots, 'time'));
        $this->getJson('/api/appointments/bootstrap')->assertJsonPath('shop.openingHours.4', [['07:00', '09:00']]);
    }

    public function test_saving_reports_booked_appointments_outside_the_new_hours(): void
    {
        $this->actingAs(User::factory()->create());
        $outside = Appointment::factory()->at('2027-03-18 17:00')->create(); // Thursday, after 16:00
        Appointment::factory()->at('2027-03-19 10:00')->create(); // inside

        $this->put('/admin/oeffnungszeiten', $this->form())
            ->assertSessionHas('status', fn (string $s): bool => str_contains($s, '1 gebuchte(r) Termin(e)') && str_contains($s, $outside->reference));

        $this->assertModelExists($outside);
    }

    public function test_reset_restores_config_hours(): void
    {
        $this->actingAs(User::factory()->create());
        $this->put('/admin/oeffnungszeiten', $this->form());

        $this->delete('/admin/oeffnungszeiten')
            ->assertRedirect('/admin/oeffnungszeiten')
            ->assertSessionHas('status', 'Standard-Öffnungszeiten wiederhergestellt.');

        $this->assertSame(0, OpeningHour::count());
        $this->assertSame('config', $this->hours()->source());
    }

    public function test_admin_nav_has_the_tab(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/termine')->assertSee('href="'.url('/admin/oeffnungszeiten').'"', false);
    }
}
