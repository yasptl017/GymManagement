<?php

namespace Database\Factories;

use App\Models\Gym;
use App\Models\StaffAccessControl;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffAccessControl>
 */
class StaffAccessControlFactory extends Factory
{
    /**
     * Define the model's default state: no permissions for any role.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gym_id' => Gym::factory(),
            'permissions' => [],
            'menu_access' => [],
        ];
    }
}
