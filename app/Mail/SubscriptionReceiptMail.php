<?php

namespace App\Mail;

use App\Models\Subscription;
use App\Support\SubscriptionReceipt;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The receipt a member is emailed, with the receipt PDF attached and a link to the online copy.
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

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => SubscriptionReceipt::pdf($this->subscription), SubscriptionReceipt::filename($this->subscription))->withMime('application/pdf'),
        ];
    }
}
