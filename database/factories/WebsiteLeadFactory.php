<?php

namespace Database\Factories;

use App\Models\WebsiteLead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebsiteLead>
 */
class WebsiteLeadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'gym_name' => fake()->company().' Fitness',
            'phone' => '9'.fake()->numerify('#########'),
            'email' => fake()->safeEmail(),
            'city' => fake()->city(),
            'branches' => 1,
            'message' => 'Please share a demo.',
            'status' => 'new',
        ];
    }
}
