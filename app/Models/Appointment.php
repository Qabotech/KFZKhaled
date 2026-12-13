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
use Illuminate\Support\Collection;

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

    /**
     * Why the customer may not cancel online (German message), or null if they may.
     * Used by the cancel page and the customer account.
     */
    public function cancellationError(): ?string
    {
        return match (true) {
            $this->status === AppointmentStatus::Cancelled => 'Dieser Termin wurde bereits storniert.',
            ! $this->status->isCancellable(),
            $this->starts_at <= CarbonImmutable::now() => 'Dieser Termin kann online nicht mehr storniert werden. Bitte rufen Sie uns an: '.config('shop.phone'),
            default => null,
        };
    }

    /**
     * Recap without personal data (services must be loaded).
     *
     * @return array{reference: string, status: string, startsAt: string, endsAt: string, services: Collection<int, string>, cancellable: bool}
     */
    public function toRecap(): array
    {
        return [
            'reference' => $this->reference,
            'status' => $this->status->value,
            'startsAt' => $this->localStart()->toIso8601String(),
            'endsAt' => $this->localEnd()->toIso8601String(),
            'services' => $this->services->pluck('name'),
            'cancellable' => $this->cancellationError() === null,
        ];
    }
}
