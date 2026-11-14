<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AppointmentRetentionTest extends TestCase
{
    use RefreshDatabase;

    private function at(string $start, AppointmentStatus $status): Appointment
    {
        return Appointment::factory()->at($start)->status($status)->create();
    }

    public function test_prune_deletes_only_old_cancelled_or_completed_appointments(): void
    {
        $this->travelTo(now()->setDate(2028, 6, 1));

        $oldCompleted = $this->at('2027-05-01 10:00', AppointmentStatus::Completed);
        $oldCompleted->services()->attach(Service::factory()->create(), ['duration_minutes' => 60]);
        $oldCancelled = $this->at('2027-05-01 12:00', AppointmentStatus::Cancelled);
        $recentCompleted = $this->at('2027-07-01 10:00', AppointmentStatus::Completed);
        $oldConfirmed = $this->at('2027-05-02 10:00', AppointmentStatus::Confirmed);

        $this->artisan('model:prune', ['--model' => [Appointment::class]])->assertSuccessful();

        $this->assertModelMissing($oldCompleted);
        $this->assertModelMissing($oldCancelled);
        $this->assertModelExists($recentCompleted);
        $this->assertModelExists($oldConfirmed);
        $this->assertSame(0, DB::table('appointment_service')->count());
    }

    public function test_complete_past_closes_finished_appointments(): void
    {
        $this->travelTo(now()->setDate(2027, 3, 17)->setTime(12, 0));

        $pastConfirmed = $this->at('2027-03-15 10:00', AppointmentStatus::Confirmed);
        $pastPending = $this->at('2027-03-15 12:00', AppointmentStatus::Pending);
        $yesterday = $this->at('2027-03-16 15:00', AppointmentStatus::Confirmed); // ended < 1 day ago
        $future = $this->at('2027-03-20 10:00', AppointmentStatus::Confirmed);

        $this->artisan('appointments:complete-past')->assertSuccessful();

        $this->assertSame(AppointmentStatus::Completed, $pastConfirmed->fresh()->status);
        $this->assertSame(AppointmentStatus::Cancelled, $pastPending->fresh()->status);
        $this->assertNotNull($pastPending->fresh()->cancelled_at);
        $this->assertSame(AppointmentStatus::Confirmed, $yesterday->fresh()->status);
        $this->assertSame(AppointmentStatus::Confirmed, $future->fresh()->status);
    }

    public function test_both_jobs_are_scheduled_daily(): void
    {
        $commands = collect(app(Schedule::class)->events())
            ->mapWithKeys(fn ($event): array => [$event->command => $event->expression]);

        $complete = $commands->first(fn ($expr, $cmd): bool => str_contains($cmd, 'appointments:complete-past'));
        $prune = $commands->first(fn ($expr, $cmd): bool => str_contains($cmd, 'model:prune') && str_contains($cmd, 'Appointment'));

        $this->assertSame('0 3 * * *', $complete);
        $this->assertSame('30 3 * * *', $prune);
    }
}
