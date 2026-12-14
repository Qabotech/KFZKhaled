<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * To the customer when the admin marks the appointment "Erledigt": thank-you,
 * optionally with a request for a Google review (admin decides per booking;
 * review requests by e-mail count as advertising in Germany, hence the
 * opt-out note in the mail).
 */
class AppointmentThankYouMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Appointment $appointment,
        public readonly bool $askForReview = true,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Vielen Dank für Ihren Besuch bei '.config('shop.name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.appointments.thanks', with: [
            'shop' => config('shop'),
            'reviewUrl' => config('shop.google_review_url'),
            'askForReview' => $this->askForReview && filled(config('shop.google_review_url')),
        ]);
    }
}
