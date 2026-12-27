<?php

namespace App\Models;

use Database\Factories\BiometricCommandFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A command waiting for, or already picked up by, a biometric device over the push (ADMS) protocol.
 */
class BiometricCommand extends Model
{
    /** @use HasFactory<BiometricCommandFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    /** @return BelongsTo<BiometricDevice, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(BiometricDevice::class, 'biometric_device_id');
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }
}
