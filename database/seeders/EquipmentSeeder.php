<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Branch::query()->get() as $branch) {
            if (! Equipment::query()->where('branch_id', $branch->id)->exists()) {
                Equipment::factory()->for($branch)->create();
            }
        }
    }
}
