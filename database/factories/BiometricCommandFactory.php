<?php

namespace Database\Factories;

use App\Models\BiometricCommand;
use App\Models\BiometricDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BiometricCommand> */
class BiometricCommandFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'biometric_device_id' => BiometricDevice::factory(),
            'action' => 'add',
            'command' => "DATA UPDATE USERINFO PIN=1\tName=Test",
            'status' => 'pending',
        ];
    }
}
