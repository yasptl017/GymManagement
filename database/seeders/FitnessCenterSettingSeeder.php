<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\FitnessCenterSetting;
use Illuminate\Database\Seeder;

class FitnessCenterSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Branch::query()->get() as $branch) {
            if (! FitnessCenterSetting::query()->where('branch_id', $branch->id)->exists()) {
                FitnessCenterSetting::factory()->for($branch)->create();
            }
        }
    }
}
