<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\OpeningHours\OpeningHours;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Weekly opening hours (/admin/oeffnungszeiten). Used for online booking
 * slots and shown on the homepage. Up to two time ranges per day
 * (e.g. Friday with a lunch break).
 */
final class OpeningHoursController extends Controller
{
    public const MAX_RANGES = 2;

    public function edit(OpeningHours $openingHours): View
    {
        return view('admin.opening-hours.edit', [
            'week' => $openingHours->weekly(),
            'source' => $openingHours->source(),
            'days' => OpeningHours::DAY_NAMES,
            'maxRanges' => self::MAX_RANGES,
        ]);
    }

    public function update(Request $request, OpeningHours $openingHours): RedirectResponse
    {
        $rules = [];
        foreach (array_keys(OpeningHours::DAY_NAMES) as $day) {
            $rules["days.{$day}.closed"] = ['boolean'];
            for ($i = 0; $i < self::MAX_RANGES; $i++) {
                $rules["days.{$day}.ranges.{$i}.open"] = ['nullable', 'date_format:H:i'];
                $rules["days.{$day}.ranges.{$i}.close"] = ['nullable', 'date_format:H:i'];
            }
        }

        $week = [];
        $validator = validator($request->all(), $rules, ['date_format' => 'Bitte eine Uhrzeit im Format HH:MM angeben.', 'boolean' => 'Ungültige Auswahl.']);

        $validator->after(function (Validator $validator) use ($request, &$week): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach (OpeningHours::DAY_NAMES as $day => $name) {
                $week[$day] = [];
                if ($request->boolean("days.{$day}.closed")) {
                    continue;
                }

                $previousClose = null;
                for ($i = 0; $i < self::MAX_RANGES; $i++) {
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
                    $validator->errors()->add("days.{$day}", "{$name}: Bitte Öffnungszeiten eintragen oder „Geschlossen“ wählen.");
                }
            }
        });

        $validator->validate();
        $openingHours->save($week);

        return redirect()->route('admin.opening-hours.edit')
            ->with('status', 'Öffnungszeiten gespeichert.'.$this->conflictNotice($openingHours));
    }

    public function reset(OpeningHours $openingHours): RedirectResponse
    {
        $openingHours->reset();

        return redirect()->route('admin.opening-hours.edit')
            ->with('status', 'Standard-Öffnungszeiten wiederhergestellt.'.$this->conflictNotice($openingHours));
    }

    /** Upcoming appointments that no longer fit into the opening hours (they are kept). */
    private function conflictNotice(OpeningHours $openingHours): string
    {
        $week = $openingHours->weekly();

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

        return ' Achtung: '.$conflicts->count().' gebuchte(r) Termin(e) liegen außerhalb der neuen Öffnungszeiten und wurden NICHT storniert: '
            .$conflicts->map(fn (Appointment $a): string => $a->reference.' ('.$a->localStart()->format('d.m. H:i').')')->join(', ');
    }
}
