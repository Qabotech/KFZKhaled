<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use App\Services\Appointments\SlotEngine;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Books an appointment if the slot is still free.
 *
 * Race safety: bookings are serialized with an atomic cache lock and the
 * availability is re-checked inside a transaction (with row locks on the
 * overlapping appointments where the database supports it).
 */
final class CreateAppointment
{
    public function __construct(private readonly SlotEngine $slots) {}

    /**
     * @param  array{customer_name: string, email: string, phone: string, vehicle_plate: string, vehicle_make: string, vehicle_model?: ?string, vehicle_mileage?: int|string|null, notes?: ?string}  $data
     * @param  list<int>  $serviceIds
     * @param  UploadedFile|null  $registration  optional Fahrzeugschein (stored on the private disk)
     * @return Appointment|null null if the slot is not (or no longer) available
     */
    public function handle(array $data, array $serviceIds, CarbonImmutable $localStart, ?string $ip, ?UploadedFile $registration = null): ?Appointment
    {
        $duration = $this->slots->durationFor($serviceIds);

        if ($duration === 0) {
            return null;
        }

        $start = $localStart->setTimezone(config('shop.timezone'));
        $end = $start->addMinutes($duration);

        // Stored before the transaction; removed again if the booking does not happen.
        $registrationPath = $registration?->store(Appointment::REGISTRATION_DIR, Appointment::REGISTRATION_DISK) ?: null;

        try {
            $appointment = $this->book($data, $serviceIds, $start, $end, $duration, $ip, $registrationPath);
        } catch (\Throwable $e) {
            $this->discard($registrationPath);

            throw $e;
        }

        if ($appointment === null) {
            $this->discard($registrationPath);
        }

        return $appointment;
    }

    private function discard(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(Appointment::REGISTRATION_DISK)->delete($path);
        }
    }

    /** @param  list<int>  $serviceIds */
    private function book(array $data, array $serviceIds, CarbonImmutable $start, CarbonImmutable $end, int $duration, ?string $ip, ?string $registrationPath): ?Appointment
    {
        return Cache::lock('appointments:create', 10)->block(5, fn (): ?Appointment => DB::transaction(
            function () use ($data, $serviceIds, $start, $end, $duration, $ip, $registrationPath): ?Appointment {
                Appointment::query()->blocking()->overlapping($start, $end)->lockForUpdate()->get(['id']);

                if (! $this->slots->isBookable($start, $duration)) {
                    return null;
                }

                $appointment = Appointment::create([
                    'customer_name' => $data['customer_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'vehicle_plate' => $data['vehicle_plate'],
                    'vehicle_make' => $data['vehicle_make'],
                    'vehicle_model' => $data['vehicle_model'] ?? null,
                    'vehicle_mileage' => isset($data['vehicle_mileage']) ? (int) $data['vehicle_mileage'] : null,
                    'vehicle_registration_path' => $registrationPath,
                    'notes' => $data['notes'] ?? null,
                    'starts_at' => $start->utc(),
                    'ends_at' => $end->utc(),
                    'status' => config('shop.booking.auto_confirm') ? AppointmentStatus::Confirmed : AppointmentStatus::Pending,
                    'cancellation_token' => (string) Str::uuid(),
                    'ip_hash' => $ip !== null ? hash_hmac('sha256', $ip, (string) config('app.key')) : null,
                ]);

                // Snapshot duration/price so later service edits don't rewrite history.
                Service::query()->active()->whereIn('id', $serviceIds)->get()
                    ->each(fn (Service $service) => $appointment->services()->attach($service->id, [
                        'duration_minutes' => $service->duration_minutes,
                        'price_from' => $service->price_from,
                    ]));

                return $appointment->load('services');
            },
        ));
    }
}
