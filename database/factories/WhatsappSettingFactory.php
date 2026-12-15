<?php

namespace Database\Factories;

use App\Models\Gym;
use App\Models\WhatsappSetting;
use App\Support\WhatsappOptions;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsappSetting>
 */
class WhatsappSettingFactory extends Factory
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
            ...WhatsappOptions::defaults(),
        ];
    }

    /**
     * With WhatsApp Cloud API credentials saved.
     */
    public function connected(): static
    {
        return $this->state([
            'phone_number_id' => '106540352242922',
            'business_account_id' => '102290129340398',
            'access_token' => 'EAAGtestTokenAbcd1234',
            'api_version' => 'v23.0',
        ]);
    }
}
