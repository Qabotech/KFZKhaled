<?php

namespace Database\Factories;

use App\Models\BlockedSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BlockedSlot>
 */
class BlockedSlotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => now('Europe/Berlin')->addWeek()->toDateString(),
            'start_time' => null,
            'end_time' => null,
            'reason' => 'Betriebsurlaub',
        ];
    }

    public function between(string $start, string $end): static
    {
        return $this->state(['start_time' => $start, 'end_time' => $end]);
    }
}
