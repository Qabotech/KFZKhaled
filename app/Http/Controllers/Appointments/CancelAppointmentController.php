<?php

namespace App\Http\Controllers\Appointments;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\SpaController;
use App\Models\Appointment;
use App\Support\AppointmentMailer;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Customer self-service cancellation via the link in the confirmation mail.
 * The token is the only credential, so responses reveal as little as possible.
 */
final class CancelAppointmentController extends Controller
{
    /**
     * GET /termin/{token}/stornieren: the Vue cancel page (data via lookup()).
     * Delegates to SpaController because route parameters are passed
     * positionally, so {token} cannot be combined with a 'page' default there.
     */
    public function show(SpaController $spa): Response
    {
        return $spa->show('terminStornieren');
    }

    /** GET /api/appointments/by-token/{token}: recap for the cancel page. */
    public function lookup(string $token): JsonResponse
    {
        return response()->json($this->find($token)->toRecap());
    }

    /** POST /termin/{token}/stornieren */
    public function __invoke(Request $request, AppointmentMailer $mailer, string $token): JsonResponse|RedirectResponse
    {
        $appointment = $this->find($token);
        $error = $appointment->cancellationError();

        if ($error === null) {
            $appointment->update([
                'status' => AppointmentStatus::Cancelled,
                'cancelled_at' => CarbonImmutable::now(),
            ]);

            $mailer->cancelledByCustomer($appointment);
        }

        if (! $request->expectsJson()) {
            return redirect()->route('appointments.cancel.show', $token);
        }

        return $error === null
            ? response()->json($appointment->toRecap())
            : response()->json(['message' => $error] + $appointment->toRecap(), 409);
    }

    private function find(string $token): Appointment
    {
        return Appointment::query()->with('services')->where('cancellation_token', $token)->firstOrFail();
    }
}
