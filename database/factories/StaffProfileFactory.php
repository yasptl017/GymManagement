<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffProfile>
 */
class StaffProfileFactory extends Factory
{
    /**
     * Define the model's default state: an active front desk executive.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->role(UserRole::Staff),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'country_code' => '+91',
            'mobile' => '97'.fake()->unique()->numerify('########'),
            'date_of_birth' => '1996-03-14',
            'gender' => 'female',
            'employee_type' => 'receptionist',
            'allow_discounting' => true,
            'only_his_clients' => false,
            'auto_allocate_leads' => false,
            'working_hours' => ['monday' => [['from' => '09:00', 'to' => '18:00']]],
            'pay_period' => 'month',
        ];
    }

    /**
     * A staff account that can no longer sign in.
     */
    public function deactivated(): static
    {
        return $this->state(fn (): array => ['deactivated_at' => now()]);
    }
}
