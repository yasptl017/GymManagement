<?php

namespace Database\Factories;

use App\Models\BiometricDevice;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BiometricDevice> */
class BiometricDeviceFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['branch_id' => Branch::factory(), 'name' => 'Main Entrance', 'serial_number' => fake()->unique()->bothify('BIO-######'), 'device_type' => 'finger', 'storage_types' => ['customers'], 'expiry_rule' => true, 'server' => 'etime'];
    }
}
