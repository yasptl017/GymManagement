<?php

namespace Database\Factories;

use App\Models\AppNotification;
use App\Models\Gym;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppNotification>
 */
class AppNotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gym_id' => Gym::factory(),
            'user_group' => 'members',
            'title' => 'Gym closed on Sunday',
            'body' => 'The gym will stay closed this Sunday for maintenance.',
            'recipient_count' => 0,
        ];
    }
}
