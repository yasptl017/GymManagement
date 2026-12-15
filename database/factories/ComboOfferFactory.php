<?php

namespace Database\Factories;

use App\Models\ComboOffer;
use App\Models\Gym;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComboOffer>
 */
class ComboOfferFactory extends Factory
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
            'name' => fake()->randomElement(['Summer', 'New Year', 'Festive']).' Combo',
        ];
    }
}
