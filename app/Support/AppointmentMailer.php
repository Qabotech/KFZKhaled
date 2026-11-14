<?php

namespace App\Support;

use App\Mail\AppointmentBookedMail;
use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the booking mails synchronously after the booking is committed.
 *
 * Not queued on purpose: on shared hosting without a queue worker queued
 * mails would silently never leave. A failing mail server must not undo or
 * fail a booking, so errors are reported (logged) instead of thrown.
 */
final class AppointmentMailer
{
    public function booked(Appointment $appointment): void
    {
        $this->send(fn () => Mail::to($appointment->email, $appointment->customer_name)
            ->send(new AppointmentBookedMail($appointment)));

        $this->send(fn () => Mail::to(config('shop.notification_email'))
            ->send(new AppointmentNotificationMail($appointment)));
    }

    public function cancelledByCustomer(Appointment $appointment): void
    {
        $this->send(fn () => Mail::to(config('shop.notification_email'))
            ->send(new AppointmentNotificationMail($appointment, cancelled: true)));
    }

    private function send(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
