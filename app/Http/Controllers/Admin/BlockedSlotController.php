<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\BlockedSlot;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Holidays, days off and blocked time ranges (wall-clock, shop timezone). */
final class BlockedSlotController extends Controller
{
    private const MAX_DAYS = 60;

    public function index(): View
    {
        return view('admin.blocked-slots.index', [
            'blocks' => BlockedSlot::query()
                ->where('date', '>=', CarbonImmutable::now(config('shop.timezone'))->toDateString())
                ->orderBy('date')
                ->orderBy('start_time')
                ->get(),
            'today' => CarbonImmutable::now(config('shop.timezone'))->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tz = config('shop.timezone');
        $today = CarbonImmutable::now($tz)->toDateString();

        $data = $request->validate([
            'date_from' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'whole_day' => ['boolean'],
            'start_time' => ['exclude_if:whole_day,true', 'required', 'date_format:H:i'],
            'end_time' => ['exclude_if:whole_day,true', 'required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['nullable', 'string', 'max:190'],
        ], [
            'date_from.required' => 'Bitte ein Datum angeben.',
            'date_from.after_or_equal' => 'Das Datum darf nicht in der Vergangenheit liegen.',
            'date_to.after_or_equal' => '„Bis" muss am oder nach „Von" liegen.',
            'start_time.required' => 'Bitte eine Startzeit angeben oder „Ganzer Tag" wählen.',
            'end_time.required' => 'Bitte eine Endzeit angeben oder „Ganzer Tag" wählen.',
            'end_time.after' => 'Die Endzeit muss nach der Startzeit liegen.',
            '*.date_format' => 'Ungültiges Datums- oder Zeitformat.',
            'reason.max' => 'Der Grund darf höchstens 190 Zeichen lang sein.',
        ]);

        $from = CarbonImmutable::parse($data['date_from'], $tz);
        $to = CarbonImmutable::parse($data['date_to'] ?? $data['date_from'], $tz);

        if ($from->diffInDays($to) >= self::MAX_DAYS) {
            return back()->withInput()->withErrors(['date_to' => 'Bitte höchstens '.self::MAX_DAYS.' Tage auf einmal sperren.']);
        }

        $wholeDay = $request->boolean('whole_day');
        $conflicts = collect();

        DB::transaction(function () use ($from, $to, $wholeDay, $data, &$conflicts): void {
            for ($day = $from; $day <= $to; $day = $day->addDay()) {
                BlockedSlot::create([
                    'date' => $day->toDateString(),
                    'start_time' => $wholeDay ? null : $data['start_time'],
                    'end_time' => $wholeDay ? null : $data['end_time'],
                    'reason' => $data['reason'] ?? null,
                ]);

                $start = $wholeDay ? $day->startOfDay() : $day->setTimeFromTimeString($data['start_time']);
                $end = $wholeDay ? $day->addDay()->startOfDay() : $day->setTimeFromTimeString($data['end_time']);
                $conflicts = $conflicts->merge(Appointment::query()->blocking()->overlapping($start, $end)->get());
            }
        });

        $message = 'Sperrzeit gespeichert.';
        if ($conflicts->isNotEmpty()) {
            $message .= ' Achtung: '.$conflicts->count().' bestehende(r) Termin(e) liegen in diesem Zeitraum und wurden NICHT storniert: '
                .$conflicts->map(fn (Appointment $a): string => $a->reference.' ('.$a->localStart()->format('d.m. H:i').')')->join(', ');
        }

        return redirect()->route('admin.blocked-slots.index')->with('status', $message);
    }

    public function destroy(BlockedSlot $blockedSlot): RedirectResponse
    {
        $blockedSlot->delete();

        return redirect()->route('admin.blocked-slots.index')->with('status', 'Sperrzeit gelöscht.');
    }
}
