<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Program;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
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
            'name' => fake()->randomElement(['Online Yoga', 'Weight Loss Challenge', 'Live Zumba']),
            'meeting_link' => 'https://meet.example.com/'.fake()->slug(2),
            'working_days' => ['Monday', 'Wednesday', 'Friday'],
            'gender' => 'unisex',
            'start_time' => '07:00',
            'end_time' => '08:00',
            'program_type' => 'all',
            'categories' => ['weight_training'],
        ];
    }
}
