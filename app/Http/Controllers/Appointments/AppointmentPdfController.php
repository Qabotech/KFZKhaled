<?php

namespace App\Http\Controllers\Appointments;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /termin/{token}/pdf: the appointment as PDF (download button for guests
 * on the booking confirmation and the cancel page). Like the cancel page, the
 * unguessable token is the only credential.
 */
final class AppointmentPdfController extends Controller
{
    public function __invoke(string $token): Response
    {
        $appointment = Appointment::query()->with('services')->where('cancellation_token', $token)->firstOrFail();

        return Pdf::loadView('pdf.appointment', self::viewData($appointment))
            ->setPaper('a4')
            // Embed only the glyphs used: ~860 KB → a few dozen KB.
            ->setOption('isFontSubsettingEnabled', true)
            ->download("Termin-{$appointment->reference}.pdf")
            ->setPrivate()
            ->setMaxAge(0)
            ->header('Cache-Control', 'private, no-store');
    }

    /** @return array<string, mixed> */
    public static function viewData(Appointment $appointment): array
    {
        return [
            'appointment' => $appointment,
            'shop' => config('shop'),
            'start' => $appointment->localStart()->locale('de'),
            'end' => $appointment->localEnd()->locale('de'),
            'cancelUrl' => $appointment->cancellationError() === null
                ? route('appointments.cancel.show', $appointment->cancellation_token)
                : null,
            'createdAt' => CarbonImmutable::now(config('shop.timezone'))->locale('de'),
        ];
    }
}
