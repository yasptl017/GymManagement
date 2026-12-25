<?php

namespace Database\Factories;

use App\Models\Gym;
use App\Models\MessagingAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessagingAccount>
 */
class MessagingAccountFactory extends Factory
{
    /**
     * An MSG91 account; use ultraMsg() or facebookApp() for the others.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gym_id' => Gym::factory(),
            'provider' => 'msg91',
            'credentials' => ['auth_key' => 'msg91-key-'.fake()->regexify('[a-z0-9]{12}')],
            'settings' => ['sender_id' => 'GYMSMS', 'templates' => ['bulk' => 'tmpl-bulk', 'test' => 'tmpl-test']],
        ];
    }

    public function ultraMsg(): static
    {
        return $this->state(['provider' => 'ultramsg', 'credentials' => ['token' => 'ultra-token-'.fake()->regexify('[a-z0-9]{12}')], 'settings' => ['instance_id' => 'instance12345']]);
    }

    public function facebookApp(): static
    {
        return $this->state(['gym_id' => null, 'provider' => 'facebook-app', 'credentials' => ['app_secret' => 'fb-secret-'.fake()->regexify('[a-z0-9]{12}')], 'settings' => ['app_id' => '1234567890']]);
    }
}
