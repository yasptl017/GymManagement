<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\TrainerAttendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainerAttendance>
 */
class TrainerAttendanceFactory extends Factory
{
    /**
     * Define the model's default state: a finished visit this morning.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->role(UserRole::Trainer),
            'checked_in_at' => today()->setTime(6, 0),
            'checked_out_at' => today()->setTime(10, 0),
        ];
    }

    /**
     * A visit that has not been checked out.
     */
    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'checked_out_at' => null,
        ]);
    }
}
