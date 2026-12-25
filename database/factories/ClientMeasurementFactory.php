<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\ClientMeasurement;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientMeasurement>
 */
class ClientMeasurementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'enquiry_id' => fn (array $attributes): int => Enquiry::factory()->create(['branch_id' => $attributes['branch_id']])->id,
            'measured_on' => fake()->dateTimeBetween('-60 days'),
            'weight_kg' => fake()->randomFloat(1, 50, 110),
            'body_fat' => fake()->randomFloat(1, 10, 35),
        ];
    }
}
