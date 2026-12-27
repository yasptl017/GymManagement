<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * An email a gym writes to the clients picked on a listing (Send Email).
 */
class ClientMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $emailSubject, public string $body, public string $clientName, public string $gymName) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->emailSubject);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.client-message');
    }
}
