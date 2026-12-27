<?php

namespace App\Models;

use Database\Factories\BiometricDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'serial_number', 'device_type', 'storage_types', 'expiry_rule', 'server'])]
class BiometricDevice extends Model
{
    /** @use HasFactory<BiometricDeviceFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['storage_types' => 'array', 'expiry_rule' => 'boolean', 'last_seen_at' => 'datetime', 'last_log_stamp' => 'integer'];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
