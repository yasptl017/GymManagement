<?php

namespace Database\Factories;

use App\Models\Coupon;
use App\Models\Gym;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gym_id' => Gym::factory(),
            'name' => '30% off for new members',
            'code' => Str::upper(fake()->unique()->bothify('????##')),
            'type' => 'percentage',
            'discount' => 30,
            'member_type' => 'new',
        ];
    }

    /**
     * Valid between the given dates.
     */
    public function between(?string $startsOn, ?string $expiresOn): static
    {
        return $this->state(['starts_on' => $startsOn, 'expires_on' => $expiresOn]);
    }

    /**
     * Payment in installments, with no discount.
     */
    public function installments(int $count = 3): static
    {
        return $this->state([
            'type' => 'installments',
            'discount' => 0,
            'installment_count' => $count,
            'installment_interval' => 1,
            'installment_period' => 'month',
            'interest_rate' => 0,
        ]);
    }
}
