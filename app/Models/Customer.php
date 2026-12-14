<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\Rules\Password;

/**
 * Customer account (guard "customer"). Not an admin: admins are App\Models\User.
 */
class Customer extends Authenticatable implements MustVerifyEmail
{
    /** Minimum length of a customer password (frontend hints say the same). */
    public const PASSWORD_MIN = 10;

    /** Password rule for registration and password reset. */
    public static function passwordRule(): Password
    {
        return Password::min(self::PASSWORD_MIN)->letters()->numbers();
    }

    /** @return array<string, string> German messages for passwordRule(). */
    public static function passwordMessages(): array
    {
        $text = 'Das Passwort muss mindestens '.self::PASSWORD_MIN.' Zeichen lang sein und Buchstaben und Zahlen enthalten.';

        return ['password.min' => $text, 'password.letters' => $text, 'password.numbers' => $text];
    }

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
