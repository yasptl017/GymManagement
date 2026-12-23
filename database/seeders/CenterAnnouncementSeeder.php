<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\CenterAnnouncement;
use Illuminate\Database\Seeder;

class CenterAnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Branch::query()->get() as $branch) {
            if (! CenterAnnouncement::query()->where('branch_id', $branch->id)->exists()) {
                CenterAnnouncement::factory()->for($branch)->create();
            }
        }
    }
}
