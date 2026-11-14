<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To the shop: a booking was made or cancelled by the customer. */
class AppointmentNotificationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Appointment $appointment,
        public readonly bool $cancelled = false,
    ) {}

    public function envelope(): Envelope
    {
        $start = $this->appointment->localStart();
        $what = $this->cancelled ? 'Termin storniert' : 'Neue Online-Terminbuchung';

        return new Envelope(
            subject: "{$what}: {$start->format('d.m.Y H:i')} – {$this->appointment->vehicle_plate}",
            replyTo: [new Address($this->appointment->email, $this->appointment->customer_name)],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.appointments.notification', with: [
            'start' => $this->appointment->localStart()->locale('de'),
            'end' => $this->appointment->localEnd()->locale('de'),
            'cancelled' => $this->cancelled,
        ]);
    }
}
