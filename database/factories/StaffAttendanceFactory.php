<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\StaffAttendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffAttendance>
 */
class StaffAttendanceFactory extends Factory
{
    /**
     * Define the model's default state: a finished visit earlier today.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'branch_id' => Branch::factory(),
            'checked_in_at' => today()->setTime(9, 0),
            'checked_out_at' => today()->setTime(13, 0),
        ];
    }

    /**
     * A visit that has not been checked out.
     */
    public function open(): static
    {
        return $this->state(fn (): array => ['checked_in_at' => now()->subHour(), 'checked_out_at' => null]);
    }
}
