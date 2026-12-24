<?php
namespace Database\Seeders;
use App\Models\AppContent;
use App\Models\Branch;
use App\Support\MembershipPlanOptions;
use Illuminate\Database\Seeder;
class AppContentSeeder extends Seeder
{
    public function run(): void
    {
        Branch::query()->each(function (Branch $branch): void {
            foreach (MembershipPlanOptions::categories() as $key => $label) {
                if (! AppContent::query()->where('branch_id', $branch->id)->where('kind', 'services')->where('data->category', $key)->exists()) {
                    $content = new AppContent(['name' => $label, 'data' => ['category' => $key, 'destination' => 'MEMBERSHIP'], 'is_active' => false]);
                    $content->kind = 'services';
                    $content->branch()->associate($branch);
                    $content->save();
                }
            }
        });
    }
}
