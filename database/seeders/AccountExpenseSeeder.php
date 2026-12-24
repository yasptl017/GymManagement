<?php

namespace Database\Seeders;

use App\Models\AccountExpense;
use Illuminate\Database\Seeder;

class AccountExpenseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            AccountExpense::factory()->create();
        }
    }
}
