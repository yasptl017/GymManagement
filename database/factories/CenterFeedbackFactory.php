<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\CenterFeedback;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CenterFeedback> */
class CenterFeedbackFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['branch_id' => Branch::factory(), 'customer_name' => fake()->name(), 'customer_email' => fake()->safeEmail(), 'feedback' => fake()->paragraph(), 'submitted_at' => now()];
    }
}
