<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    /** Statuses that occupy a slot in the calendar. */
    public static function blocking(): array
    {
        return [self::Pending, self::Confirmed];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Angefragt',
            self::Confirmed => 'Bestätigt',
            self::Cancelled => 'Storniert',
            self::Completed => 'Erledigt',
        };
    }

    public function isCancellable(): bool
    {
        return in_array($this, self::blocking(), true);
    }
}
