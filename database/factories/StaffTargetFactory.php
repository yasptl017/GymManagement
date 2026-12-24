<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\StaffTarget;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffTarget>
 */
class StaffTargetFactory extends Factory
{
    /**
     * Define the model's default state: a personal training target for this month.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'user_id' => User::factory(),
            'year' => (int) now()->year,
            'month' => (int) now()->month,
            'target_type' => 'PT',
            'commission_type' => 'FV',
            'levels' => [['target' => '50000.00', 'commission' => '2000.00']],
        ];
    }
}
