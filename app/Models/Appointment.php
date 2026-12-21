<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * @property CarbonImmutable $starts_at UTC
 * @property CarbonImmutable $ends_at UTC
 * @property AppointmentStatus $status
 * @property int|null $vehicle_mileage
 */
class Appointment extends Model
{
    use HasFactory;
    use Prunable;

    /** Private disk for uploaded Fahrzeugscheine (never publicly reachable). */
    public const REGISTRATION_DISK = 'local';

    public const REGISTRATION_DIR = 'fahrzeugscheine';

    /** Types the admin viewer shows inline (HEIC only displays in Safari, so it is download-only). */
    public const REGISTRATION_INLINE_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
    ];

    protected $fillable = [
        'customer_name',
        'email',
        'phone',
        'vehicle_plate',
        'vehicle_make',
        'vehicle_model',
        'vehicle_mileage',
        'vehicle_registration_path',
        'notes',
        'starts_at',
        'ends_at',
        'status',
        'cancellation_token',
        'ip_hash',
        'cancelled_at',
    ];

    protected $hidden = ['cancellation_token', 'ip_hash', 'vehicle_registration_path'];

    protected static function booted(): void
    {
        // DSGVO: the Fahrzeugschein is only kept while it is needed. It goes when
        // the appointment is cancelled or deleted (retention pruning).
        static::updated(function (Appointment $appointment): void {
            if ($appointment->status === AppointmentStatus::Cancelled) {
                $appointment->deleteVehicleRegistration();
            }
        });

        static::deleted(fn (Appointment $appointment) => $appointment->deleteVehicleRegistration());
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'status' => AppointmentStatus::class,
            'vehicle_mileage' => 'integer',
        ];
    }

    /** "123.456 km", or null when no Kilometerstand was given. */
    public function mileageLabel(): ?string
    {
        return $this->vehicle_mileage === null ? null : number_format($this->vehicle_mileage, 0, ',', '.').' km';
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

    public function hasVehicleRegistration(): bool
    {
        return $this->vehicle_registration_path !== null
            && Storage::disk(self::REGISTRATION_DISK)->exists($this->vehicle_registration_path);
    }

    public function vehicleRegistrationExtension(): string
    {
        return strtolower(pathinfo((string) $this->vehicle_registration_path, PATHINFO_EXTENSION));
    }

    /** "image", "pdf" or null (not viewable in the browser, download only). */
    public function vehicleRegistrationViewer(): ?string
    {
        $type = self::REGISTRATION_INLINE_TYPES[$this->vehicleRegistrationExtension()] ?? null;

        return $type === null ? null : ($type === 'application/pdf' ? 'pdf' : 'image');
    }

    /** Download name for the Fahrzeugschein, e.g. "Fahrzeugschein-KH-2026-000123-ESW-AB-123.pdf". */
    public function vehicleRegistrationFilename(): string
    {
        $plate = preg_replace('/[^A-Z0-9ÄÖÜ]+/u', '-', $this->vehicle_plate);

        return "Fahrzeugschein-{$this->reference}-{$plate}.".$this->vehicleRegistrationExtension();
    }

    public function deleteVehicleRegistration(): void
    {
        if ($this->vehicle_registration_path === null) {
            return;
        }

        Storage::disk(self::REGISTRATION_DISK)->delete($this->vehicle_registration_path);
        $this->vehicle_registration_path = null;

        // After delete() the row is gone; saving would insert it again.
        if ($this->exists) {
            $this->saveQuietly();
        }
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
