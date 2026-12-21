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

/** Fixed start times for online bookings, /admin/terminzeiten (booking-times.json). */
class BookingHoursTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake(BookingHours::DISK);
        config(['shop.booking.slot_step_minutes' => 120]);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin')); // Wednesday
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** Khaled's plan from 21.12.2026. */
    private function form(array $overrides = []): array
    {
        return ['days' => array_replace([
            1 => '10, 14, 16, 18', 2 => '10:00, 14:00, 16:00, 18:00', 3 => '10 14 16 18', 4 => '10:00;14:00;16:00;18:00',
            5 => '10:00, 15:00, 18:00', 6 => '11:00, 12:00, 15:00', 7 => '',
        ], $overrides)];
    }

    /** Fresh instance, as in a new request. */
    private function hours(): BookingHours
    {
        $this->app->forgetInstance(OpeningHours::class);
        $this->app->forgetInstance(BookingHours::class);

        return app(BookingHours::class);
    }

    /** @return array<string, bool> time => available */
    private function slots(string $date): array
    {
        $this->hours();
        $service = Service::query()->first() ?? Service::factory()->create(['duration_minutes' => 60]);
        $slots = $this->getJson("/api/appointments/slots?date={$date}&services[]={$service->id}")->assertOk()->json('slots');

        return array_column($slots, 'available', 'time');
    }

    public function test_default_is_the_opening_hours_from_the_earliest_time_on(): void
    {
        config(['shop.booking.earliest_time' => '11:00']);
        $hours = $this->hours();

        $this->assertSame('default', $hours->source());
        $this->assertNull($hours->startTimes());
        $this->assertSame([['11:00', '19:00']], $hours->weekly()[1]);
        $this->assertSame([['11:00', '12:30'], ['15:00', '19:00']], $hours->weekly()[5]);
        $this->assertSame(['11:00', '13:00', '15:00', '17:00'], $hours->defaultStartTimes(120)[1]);
        $this->assertSame(['11:00', '13:00', '15:00', '17:00'], array_keys($this->slots('2027-03-18')));
    }

    public function test_page_requires_login(): void
    {
        $this->get('/admin/terminzeiten')->assertRedirect('/admin/login');
        $this->put('/admin/terminzeiten', $this->form())->assertRedirect('/admin/login');
        $this->delete('/admin/terminzeiten')->assertRedirect('/admin/login');

        Storage::disk(BookingHours::DISK)->assertMissing(BookingHours::FILE);
    }

    public function test_admin_sets_fixed_start_times_per_weekday(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/terminzeiten')->assertOk()->assertSee('Jede Buchung belegt 2 Stunden');

        $this->put('/admin/terminzeiten', $this->form())
            ->assertRedirect('/admin/terminzeiten')->assertSessionHas('status', 'Terminzeiten gespeichert.');

        $this->assertSame(['10:00', '14:00', '16:00', '18:00'], $this->hours()->startTimes()[1]);
        $this->assertSame(['10:00', '14:00', '16:00', '18:00'], array_keys($this->slots('2027-03-18'))); // Thursday
        $this->assertSame(['10:00', '15:00', '18:00'], array_keys($this->slots('2027-03-19'))); // Friday
        $this->assertSame(['11:00', '12:00', '15:00'], array_keys($this->slots('2027-03-20'))); // Saturday
        $this->assertSame([], $this->slots('2027-03-21')); // Sunday

        $this->get('/admin/terminzeiten')->assertSee('value="10:00, 15:00, 18:00"', false);
        $this->getJson('/api/opening-hours')->assertJsonPath('weekly.5', [['09:00', '12:30'], ['15:00', '19:00']]);
    }

    public function test_a_booking_blocks_two_hours_so_overlapping_times_are_taken(): void
    {
        $this->actingAs(User::factory()->create());
        $this->put('/admin/terminzeiten', $this->form());
        Appointment::factory()->at('2027-03-20 11:00', 120)->create(); // 11:00–13:00, as a real two-hour booking

        $saturday = $this->slots('2027-03-20');
        $this->assertFalse($saturday['11:00']);
        $this->assertFalse($saturday['12:00']);
        $this->assertTrue($saturday['15:00']);
    }

    public function test_invalid_times_are_rejected_in_german(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/admin/terminzeiten', $this->form([2 => '10:00, abends', 3 => '25:00']))->assertSessionHasErrors([
            'days.2' => 'Dienstag: „abends“ ist keine gültige Uhrzeit (z. B. 10:00).',
            'days.3' => 'Mittwoch: „25:00“ ist keine gültige Uhrzeit (z. B. 10:00).',
        ]);

        $this->assertSame('default', $this->hours()->source());
    }

    public function test_saving_reports_booked_appointments_at_other_times_and_keeps_them(): void
    {
        $this->actingAs(User::factory()->create());
        $other = Appointment::factory()->at('2027-03-18 11:30')->create();

        $this->put('/admin/terminzeiten', $this->form())
            ->assertSessionHas('status', fn (string $s): bool => str_contains($s, 'NICHT storniert') && str_contains($s, $other->reference));

        $this->assertModelExists($other);
    }

    public function test_reset_and_damaged_file_fall_back_to_the_default(): void
    {
        $this->actingAs(User::factory()->create());
        $this->put('/admin/terminzeiten', $this->form());
        $this->delete('/admin/terminzeiten')->assertSessionHas('status', 'Standard-Terminzeiten wiederhergestellt.');
        $this->assertSame('default', $this->hours()->source());

        Storage::disk(BookingHours::DISK)->put(BookingHours::FILE, '{"1":["18:00","10:00"]}');
        $this->assertNull($this->hours()->startTimes());
    }
}
