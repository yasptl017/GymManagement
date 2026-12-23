<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\CenterFeedback;
use Illuminate\Database\Seeder;

class CenterFeedbackSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Branch::query()->get() as $branch) {
            if (! CenterFeedback::query()->where('branch_id', $branch->id)->exists()) {
                CenterFeedback::factory()->for($branch)->create();
            }
        }
    }
}
