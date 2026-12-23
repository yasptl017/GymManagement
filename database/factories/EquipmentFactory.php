<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Equipment> */
class EquipmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['branch_id' => Branch::factory(), 'name' => 'Treadmill', 'serial_number' => fake()->unique()->bothify('EQ-######'), 'status' => 'working', 'purchased_on' => '2026-01-01'];
    }
}
