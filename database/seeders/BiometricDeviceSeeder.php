<?php

namespace Database\Seeders;

use App\Models\BiometricDevice;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class BiometricDeviceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Branch::query()->get() as $branch) {
            if (! BiometricDevice::query()->where('branch_id', $branch->id)->exists()) {
                BiometricDevice::factory()->for($branch)->create();
            }
        }
    }
}
