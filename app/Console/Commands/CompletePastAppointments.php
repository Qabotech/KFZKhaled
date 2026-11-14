<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Console\Command;

/**
 * Closes appointments that ended more than a day ago, so the DSGVO
 * retention prune (Appointment::prunable(), cancelled/completed only)
 * eventually removes every appointment:
 *   confirmed → completed, pending (never confirmed) → cancelled.
 */
class CompletePastAppointments extends Command
{
    protected $signature = 'appointments:complete-past';

    protected $description = 'Mark past confirmed appointments as completed and past pending ones as cancelled';

    public function handle(): int
    {
        $cutoff = now()->subDay();

        $completed = Appointment::query()
            ->where('status', AppointmentStatus::Confirmed)
            ->where('ends_at', '<', $cutoff)
            ->update(['status' => AppointmentStatus::Completed, 'updated_at' => now()]);

        $cancelled = Appointment::query()
            ->where('status', AppointmentStatus::Pending)
            ->where('ends_at', '<', $cutoff)
            ->update(['status' => AppointmentStatus::Cancelled, 'cancelled_at' => now(), 'updated_at' => now()]);

        $this->info("{$completed} als erledigt markiert, {$cancelled} unbestätigte storniert.");

        return self::SUCCESS;
    }
}
