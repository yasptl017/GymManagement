<?php

namespace App\Console\Commands;

use App\Support\BiometricSync;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:sync-biometric-access')]
#[Description('Block expired members on biometric devices that enforce expiry, and let renewed members back in')]
class SyncBiometricAccess extends Command
{
    public function handle(): int
    {
        $result = BiometricSync::enforceExpiry();
        $this->info("Blocked {$result['blocked']} and unblocked {$result['unblocked']} members.");

        return self::SUCCESS;
    }
}
