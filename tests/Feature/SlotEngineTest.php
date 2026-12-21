<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\BlockedSlot;
use App\Models\Service;
use App\Services\Appointments\SlotEngine;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlotEngineTest extends TestCase
{
    use RefreshDatabase;

    private SlotEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();

        // Wednesday 2027-03-17, 08:00 Berlin. The 60-day horizon covers the spring
        // DST switch; tests for the autumn switch move "now" themselves.
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-17 08:00', 'Europe/Berlin'));
        $this->engine = new SlotEngine;
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** @return list<string> */
    private function available(string $date, int $minutes): array
    {
        return array_values(array_map(
            fn (array $slot): string => $slot['time'],
            array_filter($this->engine->slotsFor($date, $minutes), fn (array $slot): bool => $slot['available']),
        ));
    }

    /** @return list<string> */
    private function times(string $date, int $minutes): array
    {
        return array_map(fn (array $slot): string => $slot['time'], $this->engine->slotsFor($date, $minutes));
    }

    public function test_weekday_grid_follows_opening_hours_and_duration(): void
    {
        $times = $this->times('2027-03-18', 60); // Thursday 09:00–19:00

        $this->assertSame('09:00', $times[0]);
        $this->assertSame('18:00', end($times));
        $this->assertCount(19, $times);
    }

    public function test_sunday_is_closed(): void
    {
        $this->assertSame([], $this->engine->slotsFor('2027-03-21', 30));
    }

    public function test_friday_slots_never_span_the_lunch_break(): void
    {
        $times = $this->times('2027-03-19', 60); // Friday 09:00–12:30, 15:00–19:00

        $this->assertContains('11:30', $times);
        $this->assertNotContains('12:00', $times);
        $this->assertNotContains('14:30', $times);
        $this->assertSame('15:00', $times[array_search('11:30', $times, true) + 1]);
    }

    public function test_appointment_blocks_overlapping_slots_only(): void
    {
        Appointment::factory()->at('2027-03-18 10:00', 60)->create();

        $available = $this->available('2027-03-18', 60);

        $this->assertContains('09:00', $available);   // ends exactly at 10:00
        $this->assertNotContains('09:30', $available);
        $this->assertNotContains('10:00', $available);
        $this->assertNotContains('10:30', $available);
        $this->assertContains('11:00', $available);   // starts exactly at 11:00
    }

    public function test_cancelled_and_completed_appointments_do_not_block(): void
    {
        Appointment::factory()->at('2027-03-18 10:00')->status(AppointmentStatus::Cancelled)->create();
        Appointment::factory()->at('2027-03-18 12:00')->status(AppointmentStatus::Completed)->create();
        Appointment::factory()->at('2027-03-18 14:00')->status(AppointmentStatus::Pending)->create();

        $available = $this->available('2027-03-18', 60);

        $this->assertContains('10:00', $available);
        $this->assertContains('12:00', $available);
        $this->assertNotContains('14:00', $available);
    }

    public function test_capacity_allows_parallel_appointments(): void
    {
        config(['shop.booking.capacity' => 2]);
        Appointment::factory()->at('2027-03-18 10:00')->create();

        $this->assertContains('10:00', $this->available('2027-03-18', 60));

        Appointment::factory()->at('2027-03-18 10:00')->create();

        $this->assertNotContains('10:00', $this->available('2027-03-18', 60));
    }

    public function test_whole_day_and_partial_blocks(): void
    {
        BlockedSlot::factory()->create(['date' => '2027-03-18']);
        BlockedSlot::factory()->between('09:00', '12:00')->create(['date' => '2027-03-22']);

        $this->assertSame([], $this->available('2027-03-18', 30));

        $monday = $this->available('2027-03-22', 60);
        $this->assertNotContains('11:30', $monday);
        $this->assertSame('12:00', $monday[0]);
    }

    public function test_lead_time_and_past_days(): void
    {
        // now = Wed 08:00 → earliest start 10:00 today.
        $today = $this->available('2027-03-17', 30);

        $this->assertSame('10:00', $today[0]);
        $this->assertContains('09:00', $this->times('2027-03-17', 30)); // listed, but greyed out
        $this->assertSame([], $this->engine->slotsFor('2027-03-16', 30));
    }

    public function test_horizon_limit(): void
    {
        $this->assertNotSame([], $this->engine->slotsFor('2027-05-15', 30)); // Saturday, day 59
        $this->assertSame([], $this->engine->slotsFor('2027-05-17', 30));    // Monday, day 61
    }

    public function test_invalid_dates_and_zero_duration_return_nothing(): void
    {
        $this->assertSame([], $this->engine->slotsFor('2027-02-30', 30));
        $this->assertSame([], $this->engine->slotsFor('18.03.2027', 30));
        $this->assertSame([], $this->engine->slotsFor('2027-03-18', 0));
    }

    public function test_spring_dst_switch_keeps_wall_clock_times_and_utc_storage(): void
    {
        // Sat 2027-03-27 is CET (UTC+1), Mon 2027-03-29 is CEST (UTC+2).
        $this->assertSame('10:00', $this->times('2027-03-27', 60)[0]);
        $this->assertSame('09:00', $this->times('2027-03-29', 60)[0]);

        Appointment::factory()->create([
            'starts_at' => CarbonImmutable::parse('2027-03-29 07:00', 'UTC'),
            'ends_at' => CarbonImmutable::parse('2027-03-29 08:00', 'UTC'),
        ]);
        Appointment::factory()->create([
            'starts_at' => CarbonImmutable::parse('2027-03-27 09:00', 'UTC'),
            'ends_at' => CarbonImmutable::parse('2027-03-27 10:00', 'UTC'),
        ]);

        $this->assertNotContains('09:00', $this->available('2027-03-29', 60));
        $this->assertNotContains('10:00', $this->available('2027-03-27', 60));
        $this->assertContains('11:00', $this->available('2027-03-27', 60));
    }

    public function test_autumn_dst_switch(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-10-20 08:00', 'Europe/Berlin'));

        // Sat 2027-10-30 is CEST (UTC+2), Mon 2027-11-01 is CET (UTC+1).
        Appointment::factory()->create([
            'starts_at' => CarbonImmutable::parse('2027-10-30 08:00', 'UTC'),
            'ends_at' => CarbonImmutable::parse('2027-10-30 09:00', 'UTC'),
        ]);
        Appointment::factory()->create([
            'starts_at' => CarbonImmutable::parse('2027-11-01 08:00', 'UTC'),
            'ends_at' => CarbonImmutable::parse('2027-11-01 09:00', 'UTC'),
        ]);

        $this->assertNotContains('10:00', $this->available('2027-10-30', 60));
        $this->assertNotContains('09:00', $this->available('2027-11-01', 60));
        $this->assertContains('10:00', $this->available('2027-11-01', 60));
    }

    public function test_grid_on_the_dst_nights_themselves(): void
    {
        // Hypothetical night opening on Sundays to exercise the switch hours.
        config(['shop.opening_hours.7' => [['01:00', '04:00']]]);

        // Spring: 02:00–02:59 does not exist.
        $this->assertSame(['01:00', '01:30', '03:00', '03:30'], $this->times('2027-03-28', 30));

        // Autumn: 02:00–02:59 happens twice; labels are not duplicated.
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-10-20 08:00', 'Europe/Berlin'));
        $times = $this->times('2027-10-31', 30);
        $this->assertSame(array_values(array_unique($times)), $times);
        $this->assertSame(['01:00', '01:30', '02:00', '02:30', '03:00', '03:30'], $times);
    }

    public function test_days_for_month_and_is_bookable(): void
    {
        BlockedSlot::factory()->create(['date' => '2027-03-18']);

        $days = collect($this->engine->daysFor('2027-03', 60))->pluck('bookable', 'date');

        $this->assertCount(31, $days);
        $this->assertFalse($days['2027-03-16']); // past
        $this->assertTrue($days['2027-03-17']);  // today, after lead time
        $this->assertFalse($days['2027-03-18']); // blocked
        $this->assertTrue($days['2027-03-19']);
        $this->assertFalse($days['2027-03-21']); // Sunday

        $this->assertTrue($this->engine->isBookable(CarbonImmutable::parse('2027-03-19 15:00', 'Europe/Berlin'), 60));
        $this->assertFalse($this->engine->isBookable(CarbonImmutable::parse('2027-03-19 12:00', 'Europe/Berlin'), 60));
        $this->assertFalse($this->engine->isBookable(CarbonImmutable::parse('2027-03-19 15:10', 'Europe/Berlin'), 60));
        $this->assertFalse($this->engine->isBookable(CarbonImmutable::parse('2027-03-18 10:00', 'Europe/Berlin'), 60));
    }

    public function test_duration_sums_active_services_and_rounds_to_grid(): void
    {
        $a = Service::factory()->create(['duration_minutes' => 45]);
        $b = Service::factory()->create(['duration_minutes' => 20]);
        $inactive = Service::factory()->inactive()->create(['duration_minutes' => 120]);

        $this->assertSame(90, $this->engine->durationFor([$a->id, $b->id]));
        $this->assertSame(60, $this->engine->durationFor([$a->id, $inactive->id]));
        $this->assertSame(0, $this->engine->durationFor([$inactive->id]));
        $this->assertSame(0, $this->engine->durationFor([]));
    }

    public function test_earliest_time_limits_online_slots_but_not_the_opening_hours(): void
    {
        config(['shop.booking.earliest_time' => '11:00']);

        $this->assertSame('11:00', $this->times('2027-03-18', 60)[0]); // Thursday, open from 09:00
        $this->assertSame(['11:00', '11:30', '15:00'], array_slice($this->times('2027-03-19', 60), 0, 3)); // Friday
        $this->assertSame('11:00', $this->times('2027-03-20', 60)[0]); // Saturday, open from 10:00

        // The server refuses earlier starts too, not only the calendar.
        $this->assertFalse($this->engine->isBookable(CarbonImmutable::parse('2027-03-18 10:30', 'Europe/Berlin'), 60));
        $this->assertTrue($this->engine->isBookable(CarbonImmutable::parse('2027-03-18 11:00', 'Europe/Berlin'), 60));

        $this->getJson('/api/opening-hours')->assertJsonPath('weekly.4', [['09:00', '19:00']]);
    }

    public function test_two_hour_grid_offers_appointments_every_two_hours(): void
    {
        config(['shop.booking.slot_step_minutes' => 120, 'shop.booking.earliest_time' => '11:00']);
        $service = Service::factory()->create(['duration_minutes' => 45]);
        $duration = $this->engine->durationFor([$service->id]);

        $this->assertSame(120, $duration); // a 45-minute job blocks the whole two hours
        $this->assertSame(['11:00', '13:00', '15:00', '17:00'], $this->times('2027-03-18', $duration)); // Thursday 09–19
        $this->assertSame(['15:00', '17:00'], $this->times('2027-03-19', $duration)); // Friday: 11–13 does not fit before 12:30
        $this->assertFalse($this->engine->isBookable(CarbonImmutable::parse('2027-03-18 12:00', 'Europe/Berlin'), $duration));
    }
}
