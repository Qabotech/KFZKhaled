<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Http\Controllers\Admin\OpeningHoursController;
use App\Models\Appointment;
use App\Services\OpeningHours\OpeningHours;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Validator;

/**
 * Weekly schedule form (resources/views/admin/partials/week-table.blade.php),
 * shared by the opening hours and the online booking hours.
 */
trait EditsWeeklyHours
{
    /**
     * Validates days[1–7][closed|ranges] and returns the week.
     *
     * @return array<int, list<array{0: string, 1: string}>>
     */
    private function validatedWeek(Request $request, string $emptyDayMessage): array
    {
        $rules = [];
        foreach (array_keys(OpeningHours::DAY_NAMES) as $day) {
            $rules["days.{$day}.closed"] = ['boolean'];
            for ($i = 0; $i < OpeningHoursController::MAX_RANGES; $i++) {
                $rules["days.{$day}.ranges.{$i}.open"] = ['nullable', 'date_format:H:i'];
                $rules["days.{$day}.ranges.{$i}.close"] = ['nullable', 'date_format:H:i'];
            }
        }

        $week = [];
        $validator = validator($request->all(), $rules, ['date_format' => 'Bitte eine Uhrzeit im Format HH:MM angeben.', 'boolean' => 'Ungültige Auswahl.']);

        $validator->after(function (Validator $validator) use ($request, $emptyDayMessage, &$week): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach (OpeningHours::DAY_NAMES as $day => $name) {
                $week[$day] = [];
                if ($request->boolean("days.{$day}.closed")) {
                    continue;
                }

                $previousClose = null;
                for ($i = 0; $i < OpeningHoursController::MAX_RANGES; $i++) {
                    $open = $request->input("days.{$day}.ranges.{$i}.open");
                    $close = $request->input("days.{$day}.ranges.{$i}.close");
                    $field = "days.{$day}.ranges.{$i}";

                    if (blank($open) && blank($close)) {
                        continue;
                    }
                    if (blank($open) || blank($close)) {
                        $validator->errors()->add($field, "{$name}: Bitte Beginn und Ende angeben.");

                        continue 2;
                    }
                    if ($open >= $close) {
                        $validator->errors()->add($field, "{$name}: Das Ende muss nach dem Beginn liegen.");

                        continue 2;
                    }
                    if ($previousClose !== null && $open < $previousClose) {
                        $validator->errors()->add($field, "{$name}: Der zweite Zeitraum muss nach dem ersten beginnen.");

                        continue 2;
                    }

                    $week[$day][] = [$open, $close];
                    $previousClose = $close;
                }

                if ($week[$day] === []) {
                    $validator->errors()->add("days.{$day}", "{$name}: {$emptyDayMessage}");
                }
            }
        });

        $validator->validate();

        return $week;
    }

    /**
     * Upcoming appointments that no longer fit into the given week (they are kept).
     *
     * @param  array<int, list<array{0: string, 1: string}>>  $week
     * @param  string  $label  dative plural, e.g. "Öffnungszeiten"
     */
    private function conflictNotice(array $week, string $label): string
    {
        $conflicts = Appointment::query()->blocking()
            ->where('starts_at', '>=', CarbonImmutable::now())
            ->orderBy('starts_at')
            ->get()
            ->reject(function (Appointment $appointment) use ($week): bool {
                $start = $appointment->localStart()->format('H:i');
                $end = $appointment->localEnd()->format('H:i');

                foreach ($week[$appointment->localStart()->isoWeekday()] as [$open, $close]) {
                    if ($start >= $open && $end <= $close) {
                        return true;
                    }
                }

                return false;
            });

        if ($conflicts->isEmpty()) {
            return '';
        }

        return ' Achtung: '.$conflicts->count().' gebuchte(r) Termin(e) liegen außerhalb der neuen '.$label.' und wurden NICHT storniert: '
            .$conflicts->map(fn (Appointment $a): string => $a->reference.' ('.$a->localStart()->format('d.m. H:i').')')->join(', ');
    }
}
