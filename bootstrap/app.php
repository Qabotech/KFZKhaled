<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // Stateless JSON API (booking). No Sanctum: no sessions, no cookies.
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Admin area: the only place with sessions, cookies and CSRF.
        then: function (): void {
            Route::middleware('admin')
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            // Customer accounts: JSON API + e-mail confirmation link. Same
            // session/CSRF setup as the admin area, own guard ("customer").
            Route::middleware('customer')
                ->prefix('konto')
                ->name('customer.')
                ->group(base_path('routes/customer.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Security headers on every response (pages, API, admin, downloads).
        $middleware->append(SecurityHeaders::class);

        // DSGVO/TTDSG: public pages keep no server-side state, so a session
        // cookie and an XSRF-TOKEN cookie are not strictly necessary there.
        // Without these the site sets no cookies at all before consent. Only
        // the "admin" and "customer" groups below (logins) start sessions.
        $middleware->web(remove: [
            StartSession::class,
            ShareErrorsFromSession::class,
            ValidateCsrfToken::class,
        ]);

        // The admin area (routes/admin.php) needs a login, so it gets its own
        // group with session, cookies and CSRF protection. Public pages stay
        // cookie-free.
        $middleware->group('admin', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            ValidateCsrfToken::class,
            SubstituteBindings::class,
        ]);

        $middleware->group('customer', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ValidateCsrfToken::class,
            SubstituteBindings::class,
        ]);

        // Customer API guests get JSON 401 (expectsJson); anything else is an admin page.
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('konto/*') ? '/konto/anmelden' : route('admin.login'));
        $middleware->redirectUsersTo(fn (): string => route('admin.appointments.index'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // API errors (validation, 404, 429 …) are always JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*', 'konto/api/*') || $request->expectsJson(),
        );
    })->create();
