<?php

namespace App\Providers;

use App\Services\OpeningHours\GooglePlacesClient;
use App\Services\OpeningHours\OpeningHours;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(OpeningHours::class);
        $this->app->bind(GooglePlacesClient::class, fn (): GooglePlacesClient => new GooglePlacesClient(
            (string) config('services.google_places.key'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /**
     * Named limiters with separate counters per action. A plain
     * "throttle:N,M" shares one counter per IP across all routes, so browsing
     * slots would use up the 5 booking attempts.
     */
    private function configureRateLimiting(): void
    {
        $limits = [
            'appointments-read' => 60,   // bootstrap/days/slots while browsing the calendar
            'appointments-store' => 5,   // POST /api/appointments
            'appointments-cancel' => 10, // cancel page lookup + POST
            'admin-login' => 5,
        ];

        foreach ($limits as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute($perMinute)->by($name.'|'.$request->ip()));
        }
    }
}
