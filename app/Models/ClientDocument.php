<?php

namespace App\Models;

use Database\Factories\ClientDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file kept on a member's profile, such as an ID proof or a medical certificate.
 */
#[Fillable(['title', 'document_type'])]
class ClientDocument extends Model
{
    /** @use HasFactory<ClientDocumentFactory> */
    use HasFactory;

    /** The disk client documents are stored on; never public. */
    public const string DISK = 'local';

    /** @return BelongsTo<Enquiry, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
