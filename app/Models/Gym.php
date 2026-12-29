<?php

namespace App\Models;

use Database\Factories\GymFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'email', 'phone', 'admin_notes'])]
class Gym extends Model
{
    /** @use HasFactory<GymFactory> */
    use HasFactory;

    /** @var array<string, string> */
    public const array STATUSES = ['active' => 'Active', 'suspended' => 'Suspended'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['suspended_at' => 'datetime'];
    }

    /**
     * Whether the super admin has stopped the gym's logins.
     */
    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    /**
     * The periods the gym has paid the platform for, newest first.
     *
     * @return HasMany<PlatformSubscription, $this>
     */
    public function platformSubscriptions(): HasMany
    {
        return $this->hasMany(PlatformSubscription::class)->latest('ends_on')->latest('id');
    }

    /**
     * The software plan running today, if any.
     *
     * @return HasOne<PlatformSubscription, $this>
     */
    public function currentPlatformSubscription(): HasOne
    {
        return $this->hasOne(PlatformSubscription::class)->ofMany(['ends_on' => 'max', 'id' => 'max'], fn ($query) => $query->current());
    }

    /**
     * The latest software plan sold to the gym, running or not.
     *
     * @return HasOne<PlatformSubscription, $this>
     */
    public function latestPlatformSubscription(): HasOne
    {
        return $this->hasOne(PlatformSubscription::class)->ofMany(['ends_on' => 'max', 'id' => 'max'], fn ($query) => $query->whereNull('cancelled_at'));
    }

    /**
     * The gym owner who manages this gym.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * The gym this one was set up from as a private branch.
     *
     * @return BelongsTo<Gym, $this>
     */
    public function parentGym(): BelongsTo
    {
        return $this->belongsTo(Gym::class, 'parent_gym_id');
    }

    /**
     * Private branches set up from this gym, each run as a gym of its own with a separate login.
     *
     * @return HasMany<Gym, $this>
     */
    public function privateBranchGyms(): HasMany
    {
        return $this->hasMany(Gym::class, 'parent_gym_id');
    }

    /**
     * Trainers and staff who work at this gym.
     *
     * @return HasMany<User, $this>
     */
    public function staff(): HasMany
    {
        return $this->hasMany(User::class, 'gym_id');
    }

    /**
     * The gym's branches (locations).
     *
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * Membership plans the gym sells at all its branches.
     *
     * @return HasMany<MembershipPlan, $this>
     */
    public function membershipPlans(): HasMany
    {
        return $this->hasMany(MembershipPlan::class);
    }

    /**
     * @return HasMany<Coupon, $this>
     */
    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    /**
     * @return HasMany<AppNotification, $this>
     */
    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    /**
     * @return HasOne<WhatsappSetting, $this>
     */
    public function whatsappSetting(): HasOne
    {
        return $this->hasOne(WhatsappSetting::class);
    }

    /**
     * @return HasMany<ComboOffer, $this>
     */
    public function comboOffers(): HasMany
    {
        return $this->hasMany(ComboOffer::class);
    }

    /**
     * @return HasMany<MessageLog, $this>
     */
    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class);
    }
}
