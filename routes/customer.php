<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AppointmentController;
use App\Http\Controllers\Account\AuthController;
use App\Http\Controllers\Account\EmailVerificationController;
use App\Http\Controllers\Account\PasswordResetController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer accounts (prefix /konto, name customer.*, middleware "customer")
|--------------------------------------------------------------------------
| Registered in bootstrap/app.php. Session + CSRF cookies only here and on
| /admin; the account pages themselves (/konto, /konto/anmelden …) are
| cookie-free SPA shells in routes/web.php.
*/

Route::get('email/bestaetigen/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('throttle:customer-mail')
    ->name('verify');

Route::prefix('api')->name('api.')->group(function () {
    Route::get('me', [AuthController::class, 'me'])->name('me');

    Route::post('registrieren', [AuthController::class, 'register'])->middleware('throttle:customer-register')->name('register');
    Route::post('anmelden', [AuthController::class, 'login'])->middleware('throttle:customer-login')->name('login');

    Route::middleware('throttle:customer-mail')->group(function () {
        Route::post('passwort-vergessen', [PasswordResetController::class, 'forgot'])->name('password.forgot');
        Route::post('passwort-neu', [PasswordResetController::class, 'reset'])->name('password.reset');
    });

    Route::middleware('auth:customer')->group(function () {
        Route::post('abmelden', [AuthController::class, 'logout'])->name('logout');
        Route::post('email/erneut-senden', [EmailVerificationController::class, 'resend'])->middleware('throttle:customer-mail')->name('verification.resend');
        Route::get('termine', [AppointmentController::class, 'index'])->name('appointments');
        Route::delete('konto', [AccountController::class, 'destroy'])->name('destroy');
    });
});
