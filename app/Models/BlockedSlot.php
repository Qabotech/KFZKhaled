<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A day or time range in which no appointments can be booked
 * (holidays, days off). Times are wall-clock in config('shop.timezone').
 */
class BlockedSlot extends Model
{
    use HasFactory;

    protected $fillable = ['date', 'start_time', 'end_time', 'reason'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }

    public function isWholeDay(): bool
    {
        return $this->start_time === null || $this->end_time === null;
    }
}
