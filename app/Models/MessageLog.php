<?php

namespace App\Models;

use Database\Factories\MessageLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One SMS or WhatsApp message sent, or queued to be sent, to one phone number.
 */
#[Fillable(['branch_id', 'enquiry_id', 'created_by', 'channel', 'provider', 'whatsapp_device_id', 'source', 'batch', 'recipient', 'recipient_name', 'body', 'payload', 'status', 'provider_message_id', 'error', 'credits'])]
class MessageLog extends Model
{
    /** @use HasFactory<MessageLogFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['payload' => 'array', 'credits' => 'integer'];
    }

    /** @return BelongsTo<Gym, $this> */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }

    /**
     * The gym's own linked phone the message went out from.
     *
     * @return BelongsTo<WhatsappDevice, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(WhatsappDevice::class, 'whatsapp_device_id');
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }
}
