<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\TrainerOptions;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainerProfile>
 */
class TrainerProfileFactory extends Factory
{
    /**
     * Define the model's default state: an active general trainer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->role(UserRole::Trainer),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'country_code' => '+91',
            'mobile' => '98'.fake()->unique()->numerify('########'),
            'date_of_birth' => '1995-07-27',
            'gender' => 'male',
            'experience_years' => 4,
            'show_in_app' => false,
            'service_type' => 'both',
            'employee_type' => 'general_trainer',
            'working_hours' => ['monday' => [['from' => '06:00', 'to' => '10:00']]],
            'categories' => ['weight_training'],
            'app_permissions' => TrainerOptions::defaultPermissions(),
        ];
    }

    /**
     * A trainer who has been deactivated.
     */
    public function deactivated(): static
    {
        return $this->state(fn (array $attributes) => [
            'deactivated_at' => now()->subDay(),
        ]);
    }
}
