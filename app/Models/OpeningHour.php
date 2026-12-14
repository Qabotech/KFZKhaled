<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One opening interval of a weekday (see App\Services\OpeningHours\OpeningHours).
 *
 * @property int $weekday ISO 1–7
 * @property string|null $opens_at "HH:MM" (null = day closed)
 * @property string|null $closes_at
 */
class OpeningHour extends Model
{
    protected $fillable = ['weekday', 'opens_at', 'closes_at'];

    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }
}
