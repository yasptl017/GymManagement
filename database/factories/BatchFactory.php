<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Branch;
use App\Support\ClassOptions;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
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
            'name' => fake()->randomElement(['Morning Cardio', 'Evening Zumba', 'Power Yoga', 'HIIT Blast']),
            'capacity' => 20,
            'room_name' => 'Studio 1',
            'categories' => ['weight_training'],
            'working_days' => array_keys(ClassOptions::DAYS),
            'start_time' => '06:00',
            'end_time' => '07:00',
            'gender' => 'unisex',
        ];
    }
}
