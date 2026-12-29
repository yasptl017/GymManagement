<?php

namespace App\Models;

use Database\Factories\PlatformPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A software plan the platform sells to gyms: its price, how long it runs and the limits it sets.
 */
#[Fillable(['name', 'description', 'price', 'duration_months', 'max_branches', 'max_members', 'is_active'])]
class PlatformPlan extends Model
{
    /** @use HasFactory<PlatformPlanFactory> */
    use HasFactory;

    /** @var array<int, string> */
    public const array DURATIONS = [1 => 'Monthly', 3 => 'Quarterly', 6 => 'Half Yearly', 12 => 'Yearly', 24 => '2 Years'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean', 'duration_months' => 'integer', 'max_branches' => 'integer', 'max_members' => 'integer'];
    }

    /** @return HasMany<PlatformSubscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(PlatformSubscription::class);
    }

    /**
     * How long the plan runs, e.g. "Yearly" or "4 months".
     */
    public function durationLabel(): string
    {
        return self::DURATIONS[$this->duration_months] ?? $this->duration_months.' months';
    }
}
