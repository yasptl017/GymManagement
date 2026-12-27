<?php

namespace App\Mail;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The receipt a member is emailed from the subscription billing page, with a link to the invoice.
 */
class SubscriptionReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Subscription $subscription, public string $invoiceUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your receipt for '.$this->subscription->plan_name.' · '.$this->subscription->branch->name);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.subscription-receipt');
    }
}
