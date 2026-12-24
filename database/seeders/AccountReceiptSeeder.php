<?php

namespace Database\Seeders;

use App\Models\AccountReceipt;
use Illuminate\Database\Seeder;

class AccountReceiptSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            AccountReceipt::factory()->create();
        }
    }
}
