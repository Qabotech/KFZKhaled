<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\Appointments\BookingHours;
use App\Services\OpeningHours\OpeningHours;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Online booking times edited in /admin/terminzeiten (booking-hours.json). */
class BookingHoursTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake(BookingHours::DISK);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin')); // Wednesday
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** Form payload: every day 11:00–17:00 unless overridden. */
    private function form(array $overrides = []): array
    {
        $days = [];
        foreach (range(1, 7) as $day) {
            $days[$day] = ['closed' => '0', 'ranges' => [['open' => '11:00', 'close' => '17:00'], ['open' => '', 'close' => '']]];
        }

        return ['days' => array_replace($days, $overrides)];
    }

    /** Fresh instance, as in a new request. */
    private function hours(): BookingHours
    {
        $this->app->forgetInstance(OpeningHours::class);
        $this->app->forgetInstance(BookingHours::class);

        return app(BookingHours::class);
    }

    /** @return list<string> */
    private function bookableTimes(string $date): array
    {
        $this->hours();
        $service = Service::query()->first() ?? Service::factory()->create(['duration_minutes' => 60]);

        return array_column($this->getJson("/api/appointments/slots?date={$date}&services[]={$service->id}")->assertOk()->json('slots'), 'time');
    }

    public function test_default_is_the_opening_hours_from_the_earliest_time_on(): void
    {
        $this->assertSame(config('shop.opening_hours'), $this->hours()->weekly());

        config(['shop.booking.earliest_time' => '13:00']);
        $hours = $this->hours();

        $this->assertSame('default', $hours->source());
        $this->assertSame([['13:00', '19:00']], $hours->weekly()[1]);
        $this->assertSame([['15:00', '19:00']], $hours->weekly()[5]); // Friday morning is gone
        $this->assertSame([], $hours->weekly()[7]);
    }

    public function test_page_requires_login(): void
    {
        $this->get('/admin/terminzeiten')->assertRedirect('/admin/login');
        $this->put('/admin/terminzeiten', $this->form())->assertRedirect('/admin/login');
        $this->delete('/admin/terminzeiten')->assertRedirect('/admin/login');

        Storage::disk(BookingHours::DISK)->assertMissing(BookingHours::FILE);
    }

    public function test_admin_sets_times_independent_of_the_opening_hours(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/terminzeiten')->assertOk()->assertSee('Keine Termine')->assertSee('Montag – Donnerstag: 09:00 – 19:00');

        $this->put('/admin/terminzeiten', $this->form([
            4 => ['closed' => '0', 'ranges' => [['open' => '07:00', 'close' => '09:00'], ['open' => '19:00', 'close' => '21:00']]],
            5 => ['closed' => '1', 'ranges' => [['open' => '11:00', 'close' => '17:00']]],
        ]))->assertRedirect('/admin/terminzeiten')->assertSessionHas('status', 'Terminzeiten gespeichert.');

        $this->assertSame('admin', $this->hours()->source());
        $this->assertSame(['07:00', '07:30', '08:00', '19:00', '19:30', '20:00'], $this->bookableTimes('2027-03-18')); // Thursday
        $this->assertSame([], $this->bookableTimes('2027-03-19')); // Friday: open, but no appointments
        $this->assertSame('11:00', $this->bookableTimes('2027-03-21')[0]); // Sunday: closed, but appointments

        $this->getJson('/api/opening-hours')->assertJsonPath('weekly', json_decode(json_encode(config('shop.opening_hours')), true));
    }

    public function test_changing_the_opening_hours_keeps_saved_booking_times(): void
    {
        $this->actingAs(User::factory()->create());
        $this->put('/admin/terminzeiten', $this->form());

        $closed = array_fill_keys(range(1, 7), ['closed' => '1']);
        $this->put('/admin/oeffnungszeiten', ['days' => $closed])->assertSessionHasNoErrors();

        $this->assertSame([['11:00', '17:00']], $this->hours()->weekly()[1]);
    }

    public function test_invalid_input_is_rejected_in_german(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/admin/terminzeiten', $this->form([
            1 => ['closed' => '0', 'ranges' => [['open' => '17:00', 'close' => '11:00']]],
            2 => ['closed' => '0', 'ranges' => [['open' => '', 'close' => '']]],
        ]))->assertSessionHasErrors([
            'days.1.ranges.0' => 'Montag: Das Ende muss nach dem Beginn liegen.',
            'days.2' => 'Dienstag: Bitte Terminzeiten eintragen oder „Keine Termine“ wählen.',
        ]);

        $this->assertSame('default', $this->hours()->source());
    }

    public function test_saving_reports_booked_appointments_outside_the_new_times_and_keeps_them(): void
    {
        $this->actingAs(User::factory()->create());
        $outside = Appointment::factory()->at('2027-03-18 09:00')->create();

        $this->put('/admin/terminzeiten', $this->form())
            ->assertSessionHas('status', fn (string $s): bool => str_contains($s, 'außerhalb der neuen Terminzeiten') && str_contains($s, $outside->reference));

        $this->assertModelExists($outside);
    }

    public function test_reset_and_damaged_file_fall_back_to_the_default(): void
    {
        $this->actingAs(User::factory()->create());
        $this->put('/admin/terminzeiten', $this->form());
        $this->delete('/admin/terminzeiten')->assertSessionHas('status', 'Standard-Terminzeiten wiederhergestellt.');
        $this->assertSame('default', $this->hours()->source());

        Storage::disk(BookingHours::DISK)->put(BookingHours::FILE, '{"1":[["11:00"');
        $this->assertSame(config('shop.opening_hours'), $this->hours()->weekly());
    }
}
