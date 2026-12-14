<?php

namespace App\Models;

use Database\Factories\EnquiryFollowUpFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryFollowUp extends Model
{
    /** @use HasFactory<EnquiryFollowUpFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['type', 'assigned_to', 'response', 'convertibility', 'contact_type', 'next_followup_date', 'comment'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'next_followup_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Enquiry, $this>
     */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }
}
