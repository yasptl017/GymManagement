<?php

namespace Database\Factories;

use App\Models\Program;
use App\Models\ProgramCancellation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramCancellation>
 */
class ProgramCancellationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'program_id' => Program::factory(),
            'cancelled_on' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'reason' => fake()->sentence(4),
        ];
    }
}
