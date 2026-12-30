<?php

namespace App\Http\Controllers\Appointments;

use App\Actions\CreateAppointment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Appointments\AvailabilityRequest;
use App\Http\Requests\Appointments\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Models\Service;
use App\Services\Appointments\SlotEngine;
use App\Services\OpeningHours\OpeningHours;
use App\Support\AppointmentMailer;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

/**
 * JSON endpoints for the booking wizard (resources/js/booking).
 * Shop data always comes from config/shop.php.
 */
final class BookingApiController extends Controller
{
    public function __construct(private readonly SlotEngine $slots) {}

    public function bootstrap(): JsonResponse
    {
        $shop = config('shop');
        $today = CarbonImmutable::now($shop['timezone'])->startOfDay();

        return response()->json([
            'shop' => [
                'name' => $shop['name'],
                'address' => [
                    'street' => $shop['address']['street'],
                    'zipCity' => $shop['address']['zip_city'],
                    'country' => $shop['address']['country'],
                ],
                'phone' => $shop['phone'],
                'email' => $shop['email'],
                'timezone' => $shop['timezone'],
                'openingHours' => app(OpeningHours::class)->weekly(),
            ],
            'booking' => [
                'slotStepMinutes' => $shop['booking']['slot_step_minutes'],
                'minLeadMinutes' => $shop['booking']['min_lead_minutes'],
                'registrationRequired' => (bool) $shop['booking']['registration_required'],
                'today' => $today->toDateString(),
                'lastBookableDay' => $today->addDays($shop['booking']['horizon_days'])->toDateString(),
            ],
            'services' => Service::query()->active()->ordered()->get()->map(fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'description' => $service->description,
                'durationMinutes' => $service->duration_minutes,
                'priceFrom' => $service->price_from !== null ? (float) $service->price_from : null,
            ]),
            'turnstile' => [
                'enabled' => (bool) $shop['turnstile']['enabled'],
                'siteKey' => $shop['turnstile']['enabled'] ? config('services.turnstile.site_key') : null,
            ],
        ]);
    }

    public function days(AvailabilityRequest $request): JsonResponse
    {
        $duration = $this->slots->durationFor($request->serviceIds());

        return response()->json([
            'month' => $request->validated('month'),
            'durationMinutes' => $duration,
            'days' => $this->slots->daysFor($request->validated('month'), $duration),
        ]);
    }

    public function slots(AvailabilityRequest $request): JsonResponse
    {
        $duration = $this->slots->durationFor($request->serviceIds());

        return response()->json([
            'date' => $request->validated('date'),
            'durationMinutes' => $duration,
            'slots' => $this->slots->slotsFor($request->validated('date'), $duration),
        ]);
    }

    public function store(StoreAppointmentRequest $request, CreateAppointment $create, AppointmentMailer $mailer): JsonResponse
    {
        if ($request->isSpam()) {
            // Pretend success so bots don't learn about the honeypot. Nothing is stored or sent.
            return response()->json(['reference' => sprintf('KH-%s-%06d', now()->format('Y'), random_int(1, 999999))], 201);
        }

        $appointment = $create->handle(
            $request->safe()->only(['customer_name', 'email', 'phone', 'vehicle_plate', 'vehicle_make', 'vehicle_model', 'vehicle_mileage', 'notes']),
            $request->serviceIds(),
            $request->localStart(),
            $request->ip(),
            $request->file('vehicle_registration'),
        );

        if ($appointment === null) {
            return response()->json([
                'message' => 'Dieser Termin ist leider nicht mehr verfügbar. Bitte wählen Sie eine andere Uhrzeit.',
            ], 409);
        }

        $mailer->booked($appointment);

        return response()->json($this->summary($appointment), 201);
    }

    /** Booking recap for the confirmation step and the cancel page. */
    private function summary(Appointment $appointment): array
    {
        return [
            'reference' => $appointment->reference,
            'status' => $appointment->status->value,
            'startsAt' => $appointment->localStart()->toIso8601String(),
            'endsAt' => $appointment->localEnd()->toIso8601String(),
            'services' => $appointment->services->pluck('name'),
            'vehiclePlate' => $appointment->vehicle_plate,
            'cancellationToken' => $appointment->cancellation_token,
        ];
    }
}
