<?php

namespace App\Models;

use Database\Factories\EnquiryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enquiry extends Model
{
    /** @use HasFactory<EnquiryFactory> */
    use HasFactory;

    /**
     * Branch and creator are set explicitly by the controller, never from request input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'customer_name', 'customer_email', 'mobile', 'mobile_withheld', 'alternate_mobile', 'guardian_mobile',
        'date_of_birth', 'enquiry_date', 'client_rep', 'gender', 'address', 'company_name', 'gst_number',
        'aadhaar_number', 'pan_number', 'source_promotion', 'source_enquiry', 'primary_tag', 'secondary_tag',
        'assigned_trainer', 'followup_stage', 'remarks', 'referred_by_name', 'referred_member_code',
        'third_party_referral_name', 'employment_status', 'occupation', 'interested_in', 'city', 'state',
        'country', 'pincode', 'guardian_name', 'guardian_email', 'guardian_relation',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = ['aadhaar_number', 'pan_number'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mobile_withheld' => 'boolean',
            'date_of_birth' => 'date',
            'enquiry_date' => 'date',
            'interested_in' => 'array',
            'aadhaar_number' => 'encrypted',
            'pan_number' => 'encrypted',
        ];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<EnquiryFollowUp, $this>
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(EnquiryFollowUp::class);
    }

    /**
     * The most recently logged follow-up.
     *
     * @return HasOne<EnquiryFollowUp, $this>
     */
    public function latestFollowUp(): HasOne
    {
        return $this->hasOne(EnquiryFollowUp::class)->latestOfMany();
    }
}
