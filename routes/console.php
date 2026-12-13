<?php

use App\Models\Appointment;
use App\Models\Customer;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Appointment retention (DSGVO)
|--------------------------------------------------------------------------
| Requires a cron entry on the server: * * * * * php artisan schedule:run
| 1) close past appointments, 2) delete cancelled/completed ones older than
| config('shop.booking.retention_months'), and unconfirmed customer accounts
| older than Customer::UNVERIFIED_RETENTION_DAYS.
*/

Schedule::command('appointments:complete-past')->dailyAt('03:00')->timezone('Europe/Berlin');
Schedule::command('model:prune', ['--model' => [Appointment::class, Customer::class]])->dailyAt('03:30')->timezone('Europe/Berlin');
