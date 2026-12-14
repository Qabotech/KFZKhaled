<?php

use App\Http\Controllers\Appointments\BookingApiController;
use App\Http\Controllers\Appointments\CancelAppointmentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\OpeningHoursController;
use App\Http\Controllers\PopupController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Appointment booking API (prefix /api, stateless)
|--------------------------------------------------------------------------
*/

Route::prefix('appointments')->name('appointments.')->group(function () {
    Route::get('bootstrap', [BookingApiController::class, 'bootstrap'])->name('bootstrap');

    Route::middleware('throttle:appointments-read')->group(function () {
        Route::get('days', [BookingApiController::class, 'days'])->name('days');
        Route::get('slots', [BookingApiController::class, 'slots'])->name('slots');
    });

    Route::get('by-token/{token}', [CancelAppointmentController::class, 'lookup'])
        ->whereUuid('token')
        ->middleware('throttle:appointments-cancel')
        ->name('lookup');

    Route::post('', [BookingApiController::class, 'store'])
        ->middleware('throttle:appointments-store')
        ->name('store');
});

/*
|--------------------------------------------------------------------------
| Kontakt page form (e-mailed to the shop, not stored)
|--------------------------------------------------------------------------
*/

Route::post('contact', ContactController::class)->middleware('throttle:contact')->name('contact');

/*
|--------------------------------------------------------------------------
| Opening hours (homepage; edited in /admin/oeffnungszeiten)
|--------------------------------------------------------------------------
*/

Route::get('opening-hours', OpeningHoursController::class)->name('opening-hours');

/*
|--------------------------------------------------------------------------
| Homepage popup (news/offers, managed in /admin/popups)
|--------------------------------------------------------------------------
*/

Route::get('popup', [PopupController::class, 'current'])->name('popup');
