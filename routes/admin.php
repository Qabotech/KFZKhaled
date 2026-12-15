<?php

use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlockedSlotController;
use App\Http\Controllers\Admin\BookingHoursController;
use App\Http\Controllers\Admin\OpeningHoursController;
use App\Http\Controllers\Admin\PopupController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\StatisticsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin area (prefix /admin, name admin.*, middleware group "admin")
|--------------------------------------------------------------------------
| Registered in bootstrap/app.php. Session + CSRF only here.
*/

Route::middleware('guest:web')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
});

Route::middleware('auth:web')->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    Route::redirect('/', '/admin/termine');

    Route::get('termine', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('termine/{appointment}/fahrzeugschein', [AppointmentController::class, 'vehicleRegistration'])->name('appointments.registration');
    Route::get('termine/{appointment}/fahrzeugschein/ansehen', [AppointmentController::class, 'showVehicleRegistration'])->name('appointments.registration.show');
    Route::post('termine/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status');

    Route::get('statistik', StatisticsController::class)->name('statistics');

    Route::get('sperrzeiten', [BlockedSlotController::class, 'index'])->name('blocked-slots.index');
    Route::post('sperrzeiten', [BlockedSlotController::class, 'store'])->name('blocked-slots.store');
    Route::delete('sperrzeiten/{blockedSlot}', [BlockedSlotController::class, 'destroy'])->name('blocked-slots.destroy');

    Route::get('terminzeiten', [BookingHoursController::class, 'edit'])->name('booking-hours.edit');
    Route::put('terminzeiten', [BookingHoursController::class, 'update'])->name('booking-hours.update');
    Route::delete('terminzeiten', [BookingHoursController::class, 'reset'])->name('booking-hours.reset');

    Route::get('oeffnungszeiten', [OpeningHoursController::class, 'edit'])->name('opening-hours.edit');
    Route::put('oeffnungszeiten', [OpeningHoursController::class, 'update'])->name('opening-hours.update');
    Route::delete('oeffnungszeiten', [OpeningHoursController::class, 'reset'])->name('opening-hours.reset');

    Route::get('leistungen', [ServiceController::class, 'index'])->name('services.index');
    Route::post('leistungen', [ServiceController::class, 'store'])->name('services.store');
    Route::put('leistungen/{service}', [ServiceController::class, 'update'])->name('services.update');

    Route::resourceVerbs(['create' => 'neu', 'edit' => 'bearbeiten']);
    Route::resource('popups', PopupController::class)->except('show');
    Route::post('popups/{popup}/umschalten', [PopupController::class, 'toggle'])->name('popups.toggle');
});
