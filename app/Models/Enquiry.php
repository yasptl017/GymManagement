<?php

namespace App\Models;

use App\Support\EnquiryOptions;
use Database\Factories\EnquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enquiry extends Model
{
    /** @use HasFactory<EnquiryFactory> */
    use HasFactory;

    /**
     * Branch, creator and status are set explicitly by the controller, never from request input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'customer_first_name', 'customer_last_name', 'customer_email', 'country_code', 'mobile', 'mobile_withheld',
        'alternate_country_code', 'alternate_mobile', 'guardian_mobile', 'date_of_birth', 'enquiry_date',
        'client_rep_id', 'gender', 'address_line_1', 'address_line_2', 'company_name', 'gst_number',
        'aadhaar_number', 'pan_number', 'reference_number', 'source_promotion', 'source_enquiry', 'primary_tag', 'secondary_tag',
        'assigned_trainer_id', 'followup_stage', 'remarks', 'referred_by_user_id', 'referred_member_code',
        'third_party_referral_name', 'employment_status', 'occupation', 'interested_in', 'city', 'state',
        'country', 'pincode', 'guardian_first_name', 'guardian_last_name', 'guardian_email', 'guardian_relation',
        'batch_id',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = ['aadhaar_number', 'pan_number', 'signature_path', 'medical_history', 'photo_path'];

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
            'deactivated_at' => 'datetime',
            'signed_at' => 'datetime',
            'medical_history' => 'encrypted:array',
            'emergency_contact' => 'array',
            'workout_assignment' => 'array',
        ];
    }

    /**
     * The customer's first and last name together.
     *
     * @return Attribute<string, never>
     */
    protected function customerName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->customer_first_name.' '.$this->customer_last_name));
    }

    /**
     * Who referred this client: a staff member, a member code or a third party.
     *
     * @return Attribute<array{type: string, name: string}|null, never>
     */
    protected function referralFrom(): Attribute
    {
        return Attribute::get(fn (): ?array => match (true) {
            $this->referred_by_user_id !== null => ['type' => 'Staff', 'name' => $this->referredBy?->name ?? 'Former staff'],
            filled($this->referred_member_code) => ['type' => 'Member', 'name' => $this->referred_member_code],
            filled($this->third_party_referral_name) => ['type' => 'Third Party', 'name' => $this->third_party_referral_name],
            default => null,
        });
    }

    /**
     * The address on one line, skipping empty parts.
     *
     * @return Attribute<string|null, never>
     */
    protected function fullAddress(): Attribute
    {
        return Attribute::get(fn (): ?string => collect([$this->address_line_1, $this->address_line_2, $this->city, $this->state, $this->pincode])
            ->filter(fn (?string $part): bool => filled($part))
            ->implode(', ') ?: null);
    }

    /**
     * The enquiry's reference code, e.g. ENQ-000042.
     *
     * @return Attribute<string, never>
     */
    protected function code(): Attribute
    {
        return Attribute::get(fn (): string => self::codeFor($this->id));
    }

    /**
     * The enquiry id in a client code such as "ENQ-000042", "enq-42" or "42".
     */
    public static function idFromCode(string $code): ?int
    {
        return preg_match('/^(?:ENQ-?)?0*(\d{1,18})$/i', trim($code), $matches) === 1 ? (int) $matches[1] : null;
    }

    /**
     * The old software's member code in a search such as "YDL-16632542" or "16632542", if it looks like one.
     */
    public static function legacyCodeFrom(string $search): ?string
    {
        return preg_match('/^(?:YDL-?)?(\d{5,12})$/i', trim($search), $matches) === 1 ? 'YDL-'.$matches[1] : null;
    }

    /**
     * The client code for an enquiry id, e.g. ENQ-000042.
     */
    public static function codeFor(int $id): string
    {
        return 'ENQ-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Whether the client is a member: their enquiry was closed or they bought a subscription.
     *
     * @return Attribute<bool, never>
     */
    protected function isMember(): Attribute
    {
        return Attribute::get(fn (): bool => $this->status === 'converted'
            || (bool) ($this->subscriptions_exists ?? $this->subscriptions()->exists()));
    }

    /**
     * Whether the customer has a demo or training trial booked.
     *
     * @return Attribute<bool, never>
     */
    protected function hasTrialBooked(): Attribute
    {
        return Attribute::get(fn (): bool => in_array($this->followup_stage, EnquiryOptions::TRIAL_STAGES, true));
    }

    /**
     * A WhatsApp chat link for the customer's best number, if they shared one.
     *
     * @return Attribute<string|null, never>
     */
    protected function whatsappUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            [$code, $number] = $this->mobile !== null
                ? [$this->country_code, $this->mobile]
                : [$this->alternate_country_code, $this->alternate_mobile];

            return $number === null ? null : 'https://wa.me/'.preg_replace('/\D+/', '', $code.$number);
        });
    }

    /**
     * Enquiries that have not been deactivated.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * Enquiries that have been deactivated.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function deactivated(Builder $query): void
    {
        $query->whereNotNull('deactivated_at');
    }

    /**
     * Members: clients whose enquiry was closed or who bought a subscription.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function members(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->where('status', 'converted')->orWhereHas('subscriptions'));
    }

    /**
     * Clients who are still enquiries: not closed and without a subscription.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function prospects(Builder $query): void
    {
        $query->where('status', '!=', 'converted')->whereDoesntHave('subscriptions');
    }

    /**
     * Clients referred by a staff member, a member or a third party.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function referred(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNotNull('referred_by_user_id')
            ->orWhere(fn (Builder $query) => $query->whereNotNull('referred_member_code')->where('referred_member_code', '!=', ''))
            ->orWhere(fn (Builder $query) => $query->whereNotNull('third_party_referral_name')->where('third_party_referral_name', '!=', '')));
    }

    /**
     * The best number to reach the customer on, with country code.
     *
     * @return Attribute<string|null, never>
     */
    protected function contactNumber(): Attribute
    {
        return Attribute::get(fn (): ?string => match (true) {
            $this->mobile !== null => "{$this->country_code} {$this->mobile}",
            $this->alternate_mobile !== null => "{$this->alternate_country_code} {$this->alternate_mobile}",
            default => null,
        });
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
     * The employee who handled the enquiry.
     *
     * @return BelongsTo<User, $this>
     */
    public function clientRep(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_rep_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedTrainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_trainer_id');
    }

    /**
     * The trainer or employee who referred the customer.
     *
     * @return BelongsTo<User, $this>
     */
    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    /**
     * The member's fixed batch.
     *
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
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

    /**
     * Membership plans sold to this member.
     *
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The subscription that ends last.
     *
     * @return HasOne<Subscription, $this>
     */
    public function latestSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->ofMany(['end_date' => 'max', 'id' => 'max']);
    }

    /** @return HasMany<MemberAttendance, $this> */
    public function attendances(): HasMany
    {
        return $this->hasMany(MemberAttendance::class);
    }

    /** @return HasMany<ClientMeasurement, $this> */
    public function measurements(): HasMany
    {
        return $this->hasMany(ClientMeasurement::class);
    }

    /**
     * @return HasMany<ClientDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ClientDocument::class);
    }

    /**
     * @return HasMany<MemberFeedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(MemberFeedback::class);
    }

    /**
     * Challenges the member takes part in, with the team they joined.
     *
     * @return BelongsToMany<CatalogItem, $this>
     */
    public function challenges(): BelongsToMany
    {
        return $this->belongsToMany(CatalogItem::class, 'challenge_participants', 'enquiry_id', 'challenge_id')
            ->withPivot(['team_id', 'added_by'])->withTimestamps();
    }
}
