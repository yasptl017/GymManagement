<?php

namespace App\Models;

use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A membership plan sold to a member: what was sold, for which dates, and what has been paid.
 */
class Subscription extends Model
{
    /** @return HasMany<AccountSession, $this> */
    public function accountSessions(): HasMany
    {
        return $this->hasMany(AccountSession::class);
    }

    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    /**
     * Plan statuses, keyed by stored or derived value.
     *
     * @var array<string, string>
     */
    public const array STATUSES = [
        'active' => 'Active',
        'pending' => 'Pending',
        'expired' => 'Expired',
        'used' => 'Used',
    ];

    /**
     * @var array<string, string>
     */
    public const array PAYMENT_STATUSES = ['paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed'];

    /**
     * Days before the end date when an active subscription counts as about to expire.
     */
    public const int EXPIRY_WARNING_DAYS = 7;

    /**
     * Branch, member, plan and creator are set explicitly, never from request input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'plan_name', 'invoice_date', 'start_date', 'end_date', 'total_price', 'paid_amount',
        'payment_status', 'is_bounced', 'is_renewal', 'renewed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'account_data' => 'array',
            'cancelled_at' => 'datetime',
            'archived_at' => 'datetime',
            'written_off' => 'decimal:2',
            'invoice_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'total_price' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'is_bounced' => 'boolean',
            'is_renewal' => 'boolean',
            'renewed_at' => 'datetime',
        ];
    }

    /**
     * The invoice number, e.g. INV-000042.
     *
     * @return Attribute<string, never>
     */
    protected function invoiceNumber(): Attribute
    {
        return Attribute::get(fn (): string => 'INV-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT));
    }

    /**
     * What is still owed.
     *
     * @return Attribute<string, never>
     */
    protected function balance(): Attribute
    {
        return Attribute::get(fn (): string => number_format(max(0, (float) $this->total_price - (float) $this->paid_amount - (float) $this->written_off), 2, '.', ''));
    }

    /**
     * Used once renewed; otherwise pending, active or expired by its dates.
     *
     * @return Attribute<string, never>
     */
    protected function status(): Attribute
    {
        return Attribute::get(fn (): string => match (true) {
            $this->renewed_at !== null => 'used',
            $this->start_date->isAfter(today()) => 'pending',
            $this->end_date->isBefore(today()) => 'expired',
            default => 'active',
        });
    }

    /**
     * Whether an active subscription ends within the warning window.
     *
     * @return Attribute<bool, never>
     */
    protected function isAboutToExpire(): Attribute
    {
        return Attribute::get(fn (): bool => $this->status === 'active'
            && $this->end_date->lte(today()->addDays(self::EXPIRY_WARNING_DAYS)));
    }

    /**
     * Running now and not yet renewed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('renewed_at')
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today());
    }

    /**
     * Sold but not started yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('renewed_at')->whereDate('start_date', '>', today());
    }

    /**
     * Ended without being renewed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expired(Builder $query): void
    {
        $query->whereNull('renewed_at')->whereDate('end_date', '<', today());
    }

    /**
     * Replaced by a renewal.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function used(Builder $query): void
    {
        $query->whereNotNull('renewed_at');
    }

    /**
     * Active and ending within the warning window.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function aboutToExpire(Builder $query): void
    {
        $query->active()->whereDate('end_date', '<=', today()->addDays(self::EXPIRY_WARNING_DAYS));
    }

    /**
     * Renewals by members who already had a subscription.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function retained(Builder $query): void
    {
        $query->where('is_renewal', true);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * The member the plan was sold to.
     *
     * @return BelongsTo<Enquiry, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /**
     * @return BelongsTo<MembershipPlan, $this>
     */
    public function membershipPlan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
