<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        $start = CarbonImmutable::now('Europe/Berlin')->addWeek()->setTime(10, 0)->utc();

        return [
            'customer_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '0176 12345678',
            'vehicle_plate' => 'ESW-AB 123',
            'vehicle_make' => 'VW',
            'vehicle_model' => 'Golf',
            'vehicle_mileage' => null,
            'notes' => null,
            'starts_at' => $start,
            'ends_at' => $start->addHour(),
            'status' => AppointmentStatus::Confirmed,
            'cancellation_token' => (string) Str::uuid(),
            'ip_hash' => null,
        ];
    }

    /** Local (Europe/Berlin) wall-clock start, e.g. at('2027-03-29 10:00', 60). */
    public function at(string $localStart, int $minutes = 60): static
    {
        $start = CarbonImmutable::parse($localStart, 'Europe/Berlin')->utc();

        return $this->state([
            'starts_at' => $start,
            'ends_at' => $start->addMinutes($minutes),
        ]);
    }

    public function status(AppointmentStatus $status): static
    {
        return $this->state([
            'status' => $status,
            'cancelled_at' => $status === AppointmentStatus::Cancelled ? now() : null,
        ]);
    }
}
