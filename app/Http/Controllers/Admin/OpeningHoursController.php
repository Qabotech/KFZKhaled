<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\EditsWeeklyHours;
use App\Http\Controllers\Controller;
use App\Services\OpeningHours\OpeningHours;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Weekly opening hours (/admin/oeffnungszeiten), shown on the website. Online
 * booking has its own times (BookingHoursController). Up to two time ranges per day
 * (e.g. Friday with a lunch break).
 */
final class OpeningHoursController extends Controller
{
    use EditsWeeklyHours;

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
        $openingHours->save($this->validatedWeek($request, 'Bitte Öffnungszeiten eintragen oder „Geschlossen“ wählen.'));

        return redirect()->route('admin.opening-hours.edit')
            ->with('status', 'Öffnungszeiten gespeichert.'.$this->conflictNotice($openingHours->weekly(), 'Öffnungszeiten'));
    }

    public function reset(OpeningHours $openingHours): RedirectResponse
    {
        $openingHours->reset();

        return redirect()->route('admin.opening-hours.edit')
            ->with('status', 'Standard-Öffnungszeiten wiederhergestellt.'.$this->conflictNotice($openingHours->weekly(), 'Öffnungszeiten'));
    }
}
