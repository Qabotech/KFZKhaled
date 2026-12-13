<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Customer account (guard "customer"). Not an admin: admins are App\Models\User.
 */
class Customer extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    use \Illuminate\Auth\MustVerifyEmail;
    use MassPrunable;
    use Notifiable;

    /** Unconfirmed accounts are deleted after this many days (DSGVO). */
    public const UNVERIFIED_RETENTION_DAYS = 7;

    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'immutable_datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Appointments booked with this account's e-mail address, newest first.
     * Empty until the address is confirmed: otherwise anyone could register
     * with a stranger's address and read their bookings.
     *
     * @return Builder<Appointment>
     */
    public function appointments(): Builder
    {
        $query = Appointment::query()->with('services')->orderByDesc('starts_at');

        if (! $this->hasVerifiedEmail()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereRaw('LOWER(email) = ?', [mb_strtolower($this->email)]);
    }

    /** @return Builder<Customer> */
    public function prunable(): Builder
    {
        return static::query()
            ->whereNull('email_verified_at')
            ->where('created_at', '<', now()->subDays(self::UNVERIFIED_RETENTION_DAYS));
    }
}
