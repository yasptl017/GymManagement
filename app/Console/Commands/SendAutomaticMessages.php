<?php

namespace App\Console\Commands;

use App\Support\AutomaticMessages;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:send-automatic-messages')]
#[Description('Queue the automatic SMS and WhatsApp messages that are due (birthdays, expiries, balances and more)')]
class SendAutomaticMessages extends Command
{
    public function handle(): int
    {
        $queued = AutomaticMessages::run();
        $this->info("Queued {$queued['sms']} SMS and {$queued['whatsapp']} WhatsApp messages.");

        return self::SUCCESS;
    }
}
