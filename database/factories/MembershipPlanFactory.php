<?php

namespace Database\Factories;

use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Support\MembershipPlanOptions;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipPlan>
 */
class MembershipPlanFactory extends Factory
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
            'name' => fake()->randomElement(['Silver', 'Gold', 'Platinum']).' '.fake()->randomElement([1, 3, 6, 12]).' Months',
            'categories' => ['weight_training'],
            'show_in_app' => true,
            'terms_and_conditions' => MembershipPlanOptions::DEFAULT_TERMS,
            'tenure' => fake()->randomElement([1, 3, 6, 12]),
            'tenure_unit' => 'month',
            'price' => fake()->randomElement([1500, 4000, 7500, 12000]),
        ];
    }

    /**
     * A personal training plan with a set number of sessions.
     */
    public function personalTraining(int $sessions = 12): static
    {
        return $this->state(fn (array $attributes) => [
            'categories' => [MembershipPlanOptions::PersonalTrainingCategory],
            'session_count' => $sessions,
        ]);
    }

    /**
     * A plan sold at a discount.
     */
    public function discounted(float $discountedPrice): static
    {
        return $this->state(fn (array $attributes) => [
            'discounted_price' => $discountedPrice,
        ]);
    }
}
