<?php

namespace Database\Seeders;

use App\Models\AccountVendor;
use Illuminate\Database\Seeder;

class AccountVendorSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            AccountVendor::factory()->create();
        }
    }
}
