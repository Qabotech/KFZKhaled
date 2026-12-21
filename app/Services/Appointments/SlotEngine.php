<?php

namespace App\Services\Appointments;

use App\Models\Appointment;
use App\Models\BlockedSlot;
use App\Models\Service;
use Carbon\CarbonImmutable;

/**
 * Computes bookable time slots for the single shop location.
 *
 * Slots are the fixed start times from the admin ("Terminzeiten",
 * BookingHours::startTimes()); otherwise BookingHours::weekly() intervals on a
 * fixed grid (shop.booking.slot_step_minutes), where the whole appointment
 * must fit inside ONE interval (e.g. not across the Friday lunch break).
 * A slot is available if it lies after the lead time, no
 * blocked slot overlaps it and fewer than shop.booking.capacity blocking
 * appointments overlap it.
 *
 * DST: interval bounds are built from the local date + wall-clock time in
 * the shop timezone and the grid advances in real minutes, so nonexistent
 * local times (spring forward) are skipped; repeated local times (fall back)
 * are de-duplicated by their "H:i" label.
 */
final class SlotEngine
{
    /**
     * Total duration of the given active services, rounded up to the grid.
     * Returns 0 if none of the IDs is an active service.
     *
     * @param  array<int|string>  $serviceIds
     */
    public function durationFor(array $serviceIds): int
    {
        $minutes = (int) Service::query()->active()->whereIn('id', $serviceIds)->sum('duration_minutes');

        if ($minutes <= 0) {
            return 0;
        }

        $step = $this->step();

        return (int) (ceil($minutes / $step) * $step);
    }

    /**
     * @return list<array{time: string, available: bool}>
     */
    public function slotsFor(string $date, int $durationMinutes): array
    {
        $day = $this->localDay($date);

        if ($day === null || ! $this->withinHorizon($day)) {
            return [];
        }

        return $this->computeSlots($day, $durationMinutes, $this->loadBusy($day, $day));
    }

    /**
     * One entry per date of the month (YYYY-MM).
     *
     * @return list<array{date: string, bookable: bool}>
     */
    public function daysFor(string $month, int $durationMinutes): array
    {
        $first = CarbonImmutable::createFromFormat('!Y-m', $month, $this->timezone());

        if ($first === false) {
            return [];
        }

        $last = $first->endOfMonth()->startOfDay();
        $busy = $this->loadBusy($first, $last);
        $days = [];

        for ($day = $first; $day <= $last; $day = $day->addDay()) {
            $bookable = false;

            if ($this->withinHorizon($day)) {
                foreach ($this->computeSlots($day, $durationMinutes, $busy) as $slot) {
                    if ($slot['available']) {
                        $bookable = true;
                        break;
                    }
                }
            }

            $days[] = ['date' => $day->toDateString(), 'bookable' => $bookable];
        }

        return $days;
    }

    /** Whether an appointment may start at $localStart (shop timezone). */
    public function isBookable(CarbonImmutable $localStart, int $durationMinutes): bool
    {
        $local = $localStart->setTimezone($this->timezone());

        foreach ($this->slotsFor($local->toDateString(), $durationMinutes) as $slot) {
            if ($slot['time'] === $local->format('H:i')) {
                return $slot['available'];
            }
        }

        return false;
    }

    /**
     * @param  array{appointments: list<array{0: CarbonImmutable, 1: CarbonImmutable}>, blocks: list<array{0: CarbonImmutable, 1: CarbonImmutable}>}  $busy
     * @return list<array{time: string, available: bool}>
     */
    private function computeSlots(CarbonImmutable $day, int $durationMinutes, array $busy): array
    {
        if ($durationMinutes <= 0) {
            return [];
        }

        $bookingHours = app(BookingHours::class);
        $startTimes = $bookingHours->startTimes();
        $earliest = CarbonImmutable::now($this->timezone())->addMinutes((int) config('shop.booking.min_lead_minutes'));
        $capacity = (int) config('shop.booking.capacity');
        $step = $this->step();
        $slots = [];

        $addSlot = function (CarbonImmutable $start) use (&$slots, $durationMinutes, $earliest, $busy, $capacity): void {
            $label = $start->format('H:i');

            if (isset($slots[$label])) {
                return; // repeated wall-clock time on a fall-back DST day
            }

            $end = $start->addMinutes($durationMinutes);
            $slots[$label] = [
                'time' => $label,
                'available' => $start >= $earliest
                    && $this->countOverlaps($busy['blocks'], $start, $end) === 0
                    && $this->countOverlaps($busy['appointments'], $start, $end) < $capacity,
            ];
        };

        if ($startTimes !== null) {
            // Fixed start times from the admin; the booking blocks its duration from there.
            foreach ($startTimes[$day->isoWeekday()] ?? [] as $time) {
                $start = $day->setTimeFromTimeString($time);
                if ($start->format('H:i') === $time) { // skipped on a spring-forward DST day
                    $addSlot($start);
                }
            }

            return array_values($slots);
        }

        foreach ($bookingHours->weekly()[$day->isoWeekday()] ?? [] as [$open, $close]) {
            $opensAt = $day->setTimeFromTimeString($open);
            $closesAt = $day->setTimeFromTimeString($close);

            for ($start = $opensAt; $start->addMinutes($durationMinutes) <= $closesAt; $start = $start->addMinutes($step)) {
                $addSlot($start);
            }
        }

        return array_values($slots);
    }

    /**
     * Busy intervals between two local days (inclusive).
     *
     * @return array{appointments: list<array{0: CarbonImmutable, 1: CarbonImmutable}>, blocks: list<array{0: CarbonImmutable, 1: CarbonImmutable}>}
     */
    private function loadBusy(CarbonImmutable $fromDay, CarbonImmutable $toDay): array
    {
        $rangeStart = $fromDay->startOfDay();
        $rangeEnd = $toDay->addDay()->startOfDay();

        $appointments = Appointment::query()
            ->blocking()
            ->overlapping($rangeStart, $rangeEnd)
            ->get(['starts_at', 'ends_at'])
            ->map(fn (Appointment $a): array => [$a->starts_at, $a->ends_at])
            ->all();

        $blocks = BlockedSlot::query()
            ->whereBetween('date', [$fromDay->toDateString(), $toDay->toDateString()])
            ->get()
            ->map(function (BlockedSlot $block): array {
                $day = $this->localDay($block->date->format('Y-m-d'));

                return $block->isWholeDay()
                    ? [$day, $day->addDay()->startOfDay()]
                    : [$day->setTimeFromTimeString($block->start_time), $day->setTimeFromTimeString($block->end_time)];
            })
            ->all();

        return ['appointments' => array_values($appointments), 'blocks' => array_values($blocks)];
    }

    /** @param  list<array{0: CarbonImmutable, 1: CarbonImmutable}>  $intervals */
    private function countOverlaps(array $intervals, CarbonImmutable $start, CarbonImmutable $end): int
    {
        $count = 0;

        foreach ($intervals as [$busyStart, $busyEnd]) {
            if ($busyStart < $end && $busyEnd > $start) {
                $count++;
            }
        }

        return $count;
    }

    private function withinHorizon(CarbonImmutable $day): bool
    {
        $today = CarbonImmutable::now($this->timezone())->startOfDay();

        return $day >= $today && $day <= $today->addDays((int) config('shop.booking.horizon_days'));
    }

    private function localDay(string $date): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        $day = CarbonImmutable::createFromFormat('!Y-m-d', $date, $this->timezone());

        return $day !== false && $day->toDateString() === $date ? $day : null;
    }

    private function step(): int
    {
        return (int) config('shop.booking.slot_step_minutes');
    }

    private function timezone(): string
    {
        return config('shop.timezone');
    }
}
