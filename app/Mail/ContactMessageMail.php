<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** To the shop: a message from the Kontakt page form. Replies go to the visitor. */
class ContactMessageMail extends Mailable
{
    use Queueable;

    /** @param  array{name: string, email: string, phone?: ?string, message: string}  $data */
    public function __construct(public readonly array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kontaktanfrage über die Website: '.$this->data['name'],
            replyTo: [new Address($this->data['email'], $this->data['name'])],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contact.message', with: ['data' => $this->data]);
    }
}
