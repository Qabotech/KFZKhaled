<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property CarbonImmutable $starts_at UTC
 * @property CarbonImmutable $ends_at UTC
 * @property AppointmentStatus $status
 */
class Appointment extends Model
{
    use HasFactory;
    use MassPrunable;

    protected $fillable = [
        'customer_name',
        'email',
        'phone',
        'vehicle_plate',
        'vehicle_make',
        'vehicle_model',
        'notes',
        'starts_at',
        'ends_at',
        'status',
        'cancellation_token',
        'ip_hash',
        'cancelled_at',
    ];

    protected $hidden = ['cancellation_token', 'ip_hash'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'status' => AppointmentStatus::class,
        ];
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)
            ->withPivot(['duration_minutes', 'price_from']);
    }

    /** Human-readable booking reference, e.g. "KH-2026-000123". */
    protected function reference(): Attribute
    {
        return Attribute::get(fn (): string => sprintf(
            'KH-%s-%06d',
            ($this->created_at ?? now())->format('Y'),
            $this->id,
        ));
    }

    /** Start in the shop's local timezone (for display, mails, .ics). */
    public function localStart(): CarbonImmutable
    {
        return $this->starts_at->setTimezone(config('shop.timezone'));
    }

    public function localEnd(): CarbonImmutable
    {
        return $this->ends_at->setTimezone(config('shop.timezone'));
    }

    /** @param  Builder<Appointment>  $query */
    public function scopeBlocking(Builder $query): void
    {
        $query->whereIn('status', AppointmentStatus::blocking());
    }

    /**
     * Appointments that overlap [$start, $end) (UTC).
     *
     * @param  Builder<Appointment>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $query->where('starts_at', '<', $end->utc())
            ->where('ends_at', '>', $start->utc());
    }

    /**
     * DSGVO retention: cancelled/completed appointments older than
     * config('shop.booking.retention_months') are deleted (pivot cascades).
     *
     * @return Builder<Appointment>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->whereIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::Completed])
            ->where('ends_at', '<', now()->subMonths(config('shop.booking.retention_months')));
    }
}
