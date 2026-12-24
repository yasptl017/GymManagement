<?php
namespace Database\Seeders;
use App\Models\AppSetting;
use App\Models\Branch;
use Illuminate\Database\Seeder;
class AppSettingSeeder extends Seeder
{
    public function run(): void
    {
        Branch::query()->each(function (Branch $branch): void {
            if (! AppSetting::query()->where('branch_id', $branch->id)->exists()) {
                $setting = new AppSetting(['settings' => []]);
                $setting->branch()->associate($branch);
                $setting->save();
            }
        });
    }
}
