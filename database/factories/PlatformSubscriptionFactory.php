<?php

namespace Database\Factories;

use App\Models\Gym;
use App\Models\PlatformSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlatformSubscription>
 */
class PlatformSubscriptionFactory extends Factory
{
    /**
     * A year running from today.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gym_id' => Gym::factory(),
            'plan_name' => 'Growth',
            'max_branches' => 2,
            'max_members' => 1000,
            'starts_on' => today(),
            'ends_on' => today()->addYear()->subDay(),
            'amount' => 12000,
            'payment_mode' => 'upi',
        ];
    }
}
