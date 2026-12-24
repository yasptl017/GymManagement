<?php

namespace Database\Seeders;

use App\Models\AccountPayroll;
use Illuminate\Database\Seeder;

class AccountPayrollSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            AccountPayroll::factory()->create();
        }
    }
}
