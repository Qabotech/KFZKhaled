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
        return response()->json($this->recap($this->find($token)));
    }

    /** POST /termin/{token}/stornieren */
    public function __invoke(Request $request, AppointmentMailer $mailer, string $token): JsonResponse|RedirectResponse
    {
        $appointment = $this->find($token);
        $error = $this->cancellationError($appointment);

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
            ? response()->json($this->recap($appointment))
            : response()->json(['message' => $error] + $this->recap($appointment), 409);
    }

    private function find(string $token): Appointment
    {
        return Appointment::query()->with('services')->where('cancellation_token', $token)->firstOrFail();
    }

    private function cancellationError(Appointment $appointment): ?string
    {
        return match (true) {
            $appointment->status === AppointmentStatus::Cancelled => 'Dieser Termin wurde bereits storniert.',
            ! $appointment->status->isCancellable(),
            $appointment->starts_at <= CarbonImmutable::now() => 'Dieser Termin kann online nicht mehr storniert werden. Bitte rufen Sie uns an: '.config('shop.phone'),
            default => null,
        };
    }

    private function recap(Appointment $appointment): array
    {
        return [
            'reference' => $appointment->reference,
            'status' => $appointment->status->value,
            'startsAt' => $appointment->localStart()->toIso8601String(),
            'endsAt' => $appointment->localEnd()->toIso8601String(),
            'services' => $appointment->services->pluck('name'),
            'cancellable' => $this->cancellationError($appointment) === null,
        ];
    }
}
