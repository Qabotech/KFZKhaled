<?php

namespace App\Mail;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Support\IcsCalendar;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To the customer: booking confirmation with .ics and cancellation link. */
class AppointmentBookedMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Appointment $appointment) {}

    public function envelope(): Envelope
    {
        $subject = $this->appointment->status === AppointmentStatus::Pending
            ? 'Ihre Terminanfrage bei '.config('shop.name')
            : 'Ihre Terminbestätigung bei '.config('shop.name');

        return new Envelope(subject: "{$subject} ({$this->appointment->reference})");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.appointments.booked', with: [
            'shop' => config('shop'),
            'start' => $this->appointment->localStart()->locale('de'),
            'end' => $this->appointment->localEnd()->locale('de'),
            'cancelUrl' => $this->cancelUrl(),
            'pending' => $this->appointment->status === AppointmentStatus::Pending,
        ]);
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn (): string => IcsCalendar::forAppointment($this->appointment, $this->cancelUrl()),
                'termin-'.$this->appointment->reference.'.ics',
            )->withMime('text/calendar; charset=UTF-8; method=PUBLISH'),
        ];
    }

    public function cancelUrl(): string
    {
        return route('appointments.cancel.show', $this->appointment->cancellation_token);
    }
}
