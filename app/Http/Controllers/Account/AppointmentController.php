<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AppointmentController extends Controller
{
    /** GET /konto/api/termine: appointments booked with the confirmed e-mail. */
    public function index(Request $request): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        if (! $customer->hasVerifiedEmail()) {
            return response()->json(['message' => 'Bitte bestätigen Sie zuerst Ihre E-Mail-Adresse.'], 403);
        }

        return response()->json([
            'appointments' => $customer->appointments()->get()->map(fn (Appointment $appointment): array => $appointment->toRecap() + [
                'vehicle' => trim("{$appointment->vehicle_plate} · {$appointment->vehicle_make} {$appointment->vehicle_model}")
                    .($appointment->vehicle_mileage !== null ? ' · '.$appointment->mileageLabel() : ''),
                'cancelUrl' => $appointment->cancellationError() === null
                    ? route('appointments.cancel.show', $appointment->cancellation_token, absolute: false)
                    : null,
            ]),
        ]);
    }
}
