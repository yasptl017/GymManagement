<?php
namespace Database\Factories;
use App\Models\AppSetting;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<AppSetting> */
class AppSettingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['branch_id' => Branch::factory(), 'settings' => []];
    }
}
