<?php

namespace App\Models;

use Database\Factories\ClientMeasurementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A client's body measurements on one day. The branch, client and recorder are set by the controller.
 */
#[Fillable(['measured_on', 'weight_kg', 'body_fat', 'values', 'note'])]
class ClientMeasurement extends Model
{
    /** @use HasFactory<ClientMeasurementFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['measured_on' => 'date', 'weight_kg' => 'decimal:2', 'body_fat' => 'decimal:2', 'values' => 'array'];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
