<?php

namespace App\Models;

use Database\Factories\PlatformSubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A period a gym pays the platform for, with the plan's name and limits copied in when it was sold.
 */
#[Fillable(['plan_name', 'max_branches', 'max_members', 'starts_on', 'ends_on', 'amount', 'payment_mode', 'reference', 'notes'])]
class PlatformSubscription extends Model
{
    /** @use HasFactory<PlatformSubscriptionFactory> */
    use HasFactory;

    /** Days before the end date a subscription counts as expiring. */
    public const int EXPIRING_DAYS = 15;

    /** @var array<string, string> */
    public const array PAYMENT_MODES = ['cash' => 'Cash', 'upi' => 'UPI', 'bank_transfer' => 'Bank Transfer', 'card' => 'Card', 'cheque' => 'Cheque', 'free' => 'Free / Trial'];

    /** @var array<string, string> */
    public const array STATUSES = ['active' => 'Active', 'expiring' => 'Expiring Soon', 'upcoming' => 'Upcoming', 'expired' => 'Expired', 'cancelled' => 'Cancelled'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'amount' => 'decimal:2', 'cancelled_at' => 'datetime', 'max_branches' => 'integer', 'max_members' => 'integer'];
    }

    /** @return BelongsTo<Gym, $this> */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }

    /** @return BelongsTo<PlatformPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlatformPlan::class, 'platform_plan_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Subscriptions running today and not cancelled.
     *
     * @param  Builder<PlatformSubscription>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('cancelled_at')->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today());
    }

    /**
     * Subscriptions in one of the STATUSES.
     *
     * @param  Builder<PlatformSubscription>  $query
     */
    public function scopeWithStatus(Builder $query, string $status): void
    {
        match ($status) {
            'cancelled' => $query->whereNotNull('cancelled_at'),
            'upcoming' => $query->whereNull('cancelled_at')->whereDate('starts_on', '>', today()),
            'expired' => $query->whereNull('cancelled_at')->whereDate('ends_on', '<', today()),
            'expiring' => $query->current()->whereDate('ends_on', '<=', today()->addDays(self::EXPIRING_DAYS)),
            default => $query->current(),
        };
    }

    /**
     * Where the subscription stands today: one of the STATUSES keys.
     */
    public function status(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'cancelled',
            $this->starts_on->isAfter(today()) => 'upcoming',
            $this->ends_on->isBefore(today()) => 'expired',
            $this->ends_on->lte(today()->addDays(self::EXPIRING_DAYS)) => 'expiring',
            default => 'active',
        };
    }

    /**
     * Days left until the end date, counting today; zero once it has ended.
     */
    public function daysLeft(): int
    {
        return max(0, (int) today()->diffInDays($this->ends_on, false) + 1);
    }
}
