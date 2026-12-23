<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Gym;
use App\Models\TrainerLeaveRequest;
use App\Models\TrainerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainerLeaveRequest> */
class TrainerLeaveRequestFactory extends Factory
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
            'start_date' => today()->addDay(),
            'end_date' => today()->addDay(),
            'mode' => 'full',
            'status' => 'pending',
            'reason' => 'Personal appointment.',
        ];
    }

    public function approved(string $type = 'paid'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'approved',
            'leave_type' => $type,
            'reviewed_by' => Gym::findOrFail($attributes['gym_id'])->owner_id,
            'reviewed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['cancelled_at' => now()]);
    }
}
