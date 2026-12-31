<?php

namespace App\Jobs;

use App\Models\Subscription;
use App\Models\User;
use App\Support\SubscriptionReceipt;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Sends a new, renewed or paid membership's receipt to the member once the page has been answered, so making the
 * PDF and talking to the email server never slows down or breaks saving the bill.
 */
class SendSubscriptionReceipt
{
    use Dispatchable;

    public function __construct(public int $subscriptionId, public int $senderId) {}

    public function handle(): void
    {
        $subscription = Subscription::query()->find($this->subscriptionId);
        $sender = User::query()->find($this->senderId);
        if ($subscription === null || $sender === null) {
            return;
        }

        SubscriptionReceipt::sendAutomatically($subscription, $sender);
    }
}
