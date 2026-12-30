<?php

namespace Database\Factories;

use App\Models\MessagingAccount;
use App\Models\WhatsappDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsappDevice>
 */
class WhatsappDeviceFactory extends Factory
{
    /**
     * A linked, connected phone with nothing sent today; use pending() for one waiting for its QR scan.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'messaging_account_id' => MessagingAccount::factory()->state(['provider' => 'ultramsg', 'credentials' => [], 'settings' => []]),
            'name' => fake()->randomElement(['Reception', 'Owner', 'Front desk']).' phone',
            'gateway_user_id' => (string) fake()->unique()->numberBetween(1, 99999),
            'token' => fake()->regexify('[A-Za-z0-9]{48}'),
            'phone' => '91'.fake()->numerify('98########'),
            'daily_limit' => WhatsappDevice::DEFAULT_DAILY_LIMIT,
            'is_active' => true,
            'status' => 'connected',
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending', 'phone' => null]);
    }

    /**
     * A phone that has already sent the given number of messages today.
     */
    public function sentToday(int $count): static
    {
        return $this->state(fn (): array => ['sent_on' => WhatsappDevice::today(), 'sent_today' => $count]);
    }
}
