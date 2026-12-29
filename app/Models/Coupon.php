<?php

namespace App\Models;

use App\Support\CouponOptions;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    /**
     * Gym and creator are set explicitly by the controller, never from request input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name', 'code', 'type', 'discount', 'fitness_service', 'membership_plan_id', 'member_code', 'member_type',
        'starts_on', 'expires_on', 'max_redemptions', 'max_redemptions_per_member', 'min_order', 'max_order',
        'max_discount', 'terms_and_conditions', 'installment_count', 'installment_interval', 'installment_period',
        'interest_rate',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount' => 'decimal:2',
            'starts_on' => 'date',
            'expires_on' => 'date',
            'max_redemptions' => 'integer',
            'max_redemptions_per_member' => 'integer',
            'min_order' => 'decimal:2',
            'max_order' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'installment_count' => 'integer',
            'installment_interval' => 'integer',
            'interest_rate' => 'decimal:2',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * Deactivated by staff, scheduled before its start date, expired after its expiry date, otherwise active.
     *
     * @return Attribute<string, never>
     */
    protected function status(): Attribute
    {
        return Attribute::get(fn (): string => match (true) {
            $this->deactivated_at !== null => 'deactivated',
            $this->starts_on?->isAfter(today()) === true => 'scheduled',
            $this->expires_on?->isBefore(today()) === true => 'expired',
            default => 'active',
        });
    }

    /**
     * The discount as shown to staff, e.g. "₹500.00" or "30%".
     *
     * @return Attribute<string|null, never>
     */
    protected function discountLabel(): Attribute
    {
        return Attribute::get(fn (): ?string => match (true) {
            in_array($this->type, CouponOptions::FLAT_TYPES, true) => '₹'.number_format((float) $this->discount, 2),
            in_array($this->type, CouponOptions::PERCENTAGE_TYPES, true) => rtrim(rtrim((string) $this->discount, '0'), '.').'%',
            default => null,
        });
    }

    /**
     * The installment plan, e.g. "3 payments, every 1 Month".
     *
     * @return Attribute<string|null, never>
     */
    protected function installmentLabel(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->hasInstallments()
            ? sprintf(
                '%d %s, every %d %s',
                $this->installment_count,
                $this->installment_count === 1 ? 'payment' : 'payments',
                $this->installment_interval,
                CouponOptions::label('installment_period', $this->installment_period),
            )
            : null);
    }

    /**
     * Whether members can pay in installments with this coupon.
     */
    public function hasInstallments(): bool
    {
        return in_array($this->type, CouponOptions::INSTALLMENT_TYPES, true);
    }

    /**
     * The branch this is kept for; none when every branch of the gym can use it.
     *
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Gym, $this>
     */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<MembershipPlan, $this>
     */
    public function membershipPlan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class);
    }
}
