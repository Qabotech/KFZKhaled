<?php

use App\Http\Controllers\Appointments\BookingApiController;
use App\Http\Controllers\Appointments\CancelAppointmentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Appointment booking API (prefix /api, stateless)
|--------------------------------------------------------------------------
*/

Route::prefix('appointments')->name('appointments.')->group(function () {
    Route::get('bootstrap', [BookingApiController::class, 'bootstrap'])->name('bootstrap');

    Route::middleware('throttle:60,1')->group(function () {
        Route::get('days', [BookingApiController::class, 'days'])->name('days');
        Route::get('slots', [BookingApiController::class, 'slots'])->name('slots');
    });

    Route::get('by-token/{token}', [CancelAppointmentController::class, 'lookup'])
        ->whereUuid('token')
        ->middleware('throttle:10,1')
        ->name('lookup');

    Route::post('', [BookingApiController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('store');
});
