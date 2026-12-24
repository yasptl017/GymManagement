<?php

namespace Database\Seeders;

use App\Models\AppContent;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class AppContentSeeder extends Seeder
{
    /**
     * Gives every fitness center category a service row, as the Services List does when it is opened.
     */
    public function run(): void
    {
        Branch::query()->each(function (Branch $branch): void {
            foreach (array_values((array) ($branch->profile['categories'] ?? [])) as $position => $category) {
                if (is_string($category) && ! AppContent::query()->where('branch_id', $branch->id)->where('kind', 'services')->where('name', $category)->exists()) {
                    $content = new AppContent(['name' => $category, 'data' => ['custom_name' => null, 'destination' => null], 'is_active' => true, 'ordering' => $position]);
                    $content->kind = 'services';
                    $content->branch()->associate($branch);
                    $content->save();
                }
            }
        });
    }
}
