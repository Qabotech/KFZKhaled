<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\EditsWeeklyHours;
use App\Http\Controllers\Controller;
use App\Services\Appointments\BookingHours;
use App\Services\OpeningHours\OpeningHours;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Weekly times for online appointments (/admin/terminzeiten), independent of
 * the opening hours shown on the website.
 */
final class BookingHoursController extends Controller
{
    use EditsWeeklyHours;

    public function edit(BookingHours $bookingHours, OpeningHours $openingHours): View
    {
        return view('admin.booking-hours.edit', [
            'week' => $bookingHours->weekly(),
            'source' => $bookingHours->source(),
            'openingLines' => $openingHours->germanLines(),
            'days' => OpeningHours::DAY_NAMES,
            'maxRanges' => OpeningHoursController::MAX_RANGES,
        ]);
    }

    public function update(Request $request, BookingHours $bookingHours): RedirectResponse
    {
        $bookingHours->save($this->validatedWeek($request, 'Bitte Terminzeiten eintragen oder „Keine Termine“ wählen.'));

        return redirect()->route('admin.booking-hours.edit')
            ->with('status', 'Terminzeiten gespeichert.'.$this->conflictNotice($bookingHours->weekly(), 'Terminzeiten'));
    }

    public function reset(BookingHours $bookingHours): RedirectResponse
    {
        $bookingHours->reset();

        return redirect()->route('admin.booking-hours.edit')
            ->with('status', 'Standard-Terminzeiten wiederhergestellt.'.$this->conflictNotice($bookingHours->weekly(), 'Terminzeiten'));
    }
}
