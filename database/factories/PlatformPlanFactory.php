<?php

namespace Database\Factories;

use App\Models\PlatformPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlatformPlan>
 */
class PlatformPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Starter', 'Growth', 'Pro']).' '.fake()->unique()->numberBetween(1, 9999),
            'description' => 'Members, billing and messaging.',
            'price' => 12000,
            'duration_months' => 12,
            'max_branches' => 2,
            'max_members' => 1000,
            'is_active' => true,
        ];
    }
}
