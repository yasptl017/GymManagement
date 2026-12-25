<?php

namespace Database\Factories;

use App\Models\Gym;
use App\Models\MessageLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageLog>
 */
class MessageLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gym_id' => Gym::factory(),
            'channel' => 'sms',
            'provider' => 'msg91',
            'source' => 'TEST',
            'recipient' => '91'.fake()->numerify('9#########'),
            'body' => fake()->sentence(),
            'status' => 'SENT',
            'credits' => 1,
        ];
    }

    public function failed(): static
    {
        return $this->state(['status' => 'FAILED', 'error' => 'Delivery failed']);
    }
}
