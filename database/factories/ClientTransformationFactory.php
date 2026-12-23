<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\ClientTransformation;
use App\Models\Gym;
use App\Models\TrainerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClientTransformation> */
class ClientTransformationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'gym_id' => Gym::factory(),
            'branch_id' => fn (array $attributes) => Branch::factory()->create(['gym_id' => $attributes['gym_id']])->id,
            'trainer_id' => function (array $attributes): int {
                $trainer = User::factory()->role(UserRole::Trainer)->create(['gym_id' => $attributes['gym_id']]);
                TrainerProfile::factory()->for($trainer)->create(['branch_id' => $attributes['branch_id']]);

                return $trainer->id;
            },
            'client_name' => fake()->name(),
            'period' => 3,
            'unit' => 'Months',
            'title' => 'Strength and fitness',
            'description' => 'Consistent training and improved fitness.',
        ];
    }
}
