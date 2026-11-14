<?php

use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin area (prefix /admin, name admin.*, middleware group "admin")
|--------------------------------------------------------------------------
| Registered in bootstrap/app.php. Session + CSRF only here.
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    Route::redirect('/', '/admin/termine');

    Route::get('termine', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('termine/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status');
});
