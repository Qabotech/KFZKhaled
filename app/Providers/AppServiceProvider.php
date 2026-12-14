<?php

namespace App\Providers;

use App\Models\Customer;
use App\Services\OpeningHours\OpeningHours;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One read of the opening_hours table per request.
        $this->app->singleton(OpeningHours::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->configureCustomerMails();
    }

    /**
     * German texts for the customer account e-mails; links point to the
     * account routes (routes/customer.php) and Vue pages (/konto/…).
     */
    private function configureCustomerMails(): void
    {
        VerifyEmail::createUrlUsing(fn (object $notifiable): string => URL::temporarySignedRoute(
            'customer.verify',
            now()->addHours(24),
            ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())],
        ));

        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject('Bitte bestätigen Sie Ihre E-Mail-Adresse – '.config('shop.name'))
            ->greeting("Guten Tag {$notifiable->name},")
            ->line('vielen Dank für Ihre Registrierung. Bitte bestätigen Sie Ihre E-Mail-Adresse, damit wir Ihnen Ihre Termine im Kundenkonto anzeigen können.')
            ->action('E-Mail-Adresse bestätigen', $url)
            ->line('Der Link ist 24 Stunden gültig. Unbestätigte Konten löschen wir nach '.Customer::UNVERIFIED_RETENTION_DAYS.' Tagen automatisch.')
            ->line('Falls Sie sich nicht registriert haben, können Sie diese E-Mail ignorieren.')
            ->salutation('Ihr Team von '.config('shop.name')));

        // Link to the Vue page /konto/passwort-neu, which posts to customer.api.password.reset.
        ResetPassword::toMailUsing(fn (object $notifiable, string $token): MailMessage => (new MailMessage)
            ->subject('Passwort zurücksetzen – '.config('shop.name'))
            ->greeting('Guten Tag,')
            ->line('Sie haben angefordert, das Passwort für Ihr Kundenkonto zurückzusetzen.')
            ->action('Neues Passwort festlegen', url('/konto/passwort-neu').'?'.http_build_query([
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]))
            ->line('Der Link ist 60 Minuten gültig. Falls Sie das nicht waren, müssen Sie nichts tun.')
            ->salutation('Ihr Team von '.config('shop.name')));
    }

    /**
     * Named limiters with separate counters per action. A plain
     * "throttle:N,M" shares one counter per IP across all routes, so browsing
     * slots would use up the 5 booking attempts.
     */
    /** Login attempts per e-mail address and hour, across all IPs. */
    private const LOGIN_ATTEMPTS_PER_ACCOUNT_HOUR = 20;

    private function configureRateLimiting(): void
    {
        $limits = [
            'appointments-read' => 60,   // bootstrap/days/slots while browsing the calendar
            'appointments-store' => 5,   // POST /api/appointments
            'appointments-cancel' => 10, // cancel page lookup + POST
            'admin-login' => 5,
            'customer-login' => 5,
            'customer-register' => 5,
            'customer-mail' => 6,        // verify link, resend, password reset
            'contact' => 3,              // POST /api/contact (Kontakt page form)
        ];

        foreach ($limits as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute($perMinute)->by($name.'|'.$request->ip()));
        }

        // Logins: additionally per account, so guessing one password from many
        // IPs is limited too (20 attempts per hour and e-mail address).
        foreach (['admin-login', 'customer-login'] as $name) {
            RateLimiter::for($name, fn (Request $request): array => [
                Limit::perMinute($limits[$name])->by($name.'|'.$request->ip()),
                Limit::perHour(self::LOGIN_ATTEMPTS_PER_ACCOUNT_HOUR)->by($name.'|account|'.mb_strtolower((string) $request->input('email'))),
            ]);
        }
    }
}
