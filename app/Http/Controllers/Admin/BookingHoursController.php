<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\Appointments\BookingHours;
use App\Services\OpeningHours\OpeningHours;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Fixed start times for online appointments per weekday
 * (/admin/terminzeiten), independent of the opening hours on the website.
 */
final class BookingHoursController extends Controller
{
    public function edit(BookingHours $bookingHours, OpeningHours $openingHours): View
    {
        $step = (int) config('shop.booking.slot_step_minutes');

        return view('admin.booking-hours.edit', [
            'times' => $bookingHours->startTimes() ?? $bookingHours->defaultStartTimes($step),
            'source' => $bookingHours->source(),
            'openingLines' => $openingHours->germanLines(),
            'days' => OpeningHours::DAY_NAMES,
            'blockHours' => $step % 60 === 0 ? $step / 60 : null,
        ]);
    }

    public function update(Request $request, BookingHours $bookingHours): RedirectResponse
    {
        $times = [];
        $errors = [];

        foreach (OpeningHours::DAY_NAMES as $day => $name) {
            $input = $request->input("days.{$day}");
            if ($input !== null && ! is_string($input)) {
                $errors["days.{$day}"] = "{$name}: Ungültige Eingabe.";

                continue;
            }

            $times[$day] = [];
            foreach (preg_split('/[\s,;]+/', trim((string) $input), -1, PREG_SPLIT_NO_EMPTY) as $part) {
                $time = self::parseTime($part);
                if ($time === null) {
                    $errors["days.{$day}"] = "{$name}: „{$part}“ ist keine gültige Uhrzeit (z. B. 10:00).";

                    continue 2;
                }
                $times[$day][] = $time;
            }

            $times[$day] = array_values(array_unique($times[$day]));
            sort($times[$day]);

            if (count($times[$day]) > BookingHours::MAX_TIMES_PER_DAY) {
                $errors["days.{$day}"] = "{$name}: Höchstens ".BookingHours::MAX_TIMES_PER_DAY.' Uhrzeiten.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $bookingHours->save($times);

        return redirect()->route('admin.booking-hours.edit')
            ->with('status', 'Terminzeiten gespeichert.'.$this->conflictNotice($times));
    }

    public function reset(BookingHours $bookingHours): RedirectResponse
    {
        $bookingHours->reset();

        return redirect()->route('admin.booking-hours.edit')
            ->with('status', 'Standard-Terminzeiten wiederhergestellt.');
    }

    /** "10", "10:00", "10.00", "9:30" → "HH:MM"; null if not a time. */
    private static function parseTime(string $value): ?string
    {
        if (! preg_match('/^(\d{1,2})(?:[:.](\d{2}))?(?:uhr)?$/i', $value, $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $minute = (int) ($m[2] ?? 0);

        return $hour <= 23 && $minute <= 59 ? sprintf('%02d:%02d', $hour, $minute) : null;
    }

    /**
     * Upcoming appointments that no longer start at one of the new times (they are kept).
     *
     * @param  array<int, list<string>>  $times
     */
    private function conflictNotice(array $times): string
    {
        $conflicts = Appointment::query()->blocking()
            ->where('starts_at', '>=', CarbonImmutable::now())
            ->orderBy('starts_at')
            ->get()
            ->reject(fn (Appointment $a): bool => in_array($a->localStart()->format('H:i'), $times[$a->localStart()->isoWeekday()], true));

        if ($conflicts->isEmpty()) {
            return '';
        }

        return ' Hinweis: '.$conflicts->count().' gebuchte(r) Termin(e) beginnen nicht zu einer der neuen Uhrzeiten und wurden NICHT storniert: '
            .$conflicts->map(fn (Appointment $a): string => $a->reference.' ('.$a->localStart()->format('d.m. H:i').')')->join(', ');
    }
}
