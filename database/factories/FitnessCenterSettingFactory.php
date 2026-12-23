<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\FitnessCenterSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FitnessCenterSetting> */
class FitnessCenterSettingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['branch_id' => Branch::factory(), 'settings' => ['currency' => ['currency' => 'INR', 'tax_name' => 'GST']]];
    }
}
