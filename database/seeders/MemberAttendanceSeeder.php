<?php

namespace Database\Seeders;

use App\Models\Enquiry;
use App\Models\MemberAttendance;
use Illuminate\Database\Seeder;

class MemberAttendanceSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        Enquiry::query()->whereHas('subscriptions')->whereDoesntHave('attendances')->each(function (Enquiry $member): void {
            MemberAttendance::factory()->create(['enquiry_id' => $member->id, 'branch_id' => $member->branch_id]);
        });
    }
}
