<?php

namespace App\Models;

use Database\Factories\ComboOfferFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ComboOffer extends Model
{
    /** @use HasFactory<ComboOfferFactory> */
    use HasFactory;

    /**
     * Gym and creator are set explicitly by the controller, never from request input.
     *
     * @var list<string>
     */
    protected $fillable = ['name'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['deactivated_at' => 'datetime'];
    }

    /**
     * What the plans in the combo sell for together, e.g. "5500.00".
     *
     * @return Attribute<string, never>
     */
    protected function totalPrice(): Attribute
    {
        return Attribute::get(fn (): string => sprintf('%.2f', $this->membershipPlans->sum(fn (MembershipPlan $plan): float => (float) $plan->total_price)));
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
     * @return BelongsToMany<MembershipPlan, $this>
     */
    public function membershipPlans(): BelongsToMany
    {
        return $this->belongsToMany(MembershipPlan::class);
    }
}
