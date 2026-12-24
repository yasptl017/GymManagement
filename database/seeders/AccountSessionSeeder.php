<?php

namespace Database\Seeders;

use App\Models\AccountSession;
use Illuminate\Database\Seeder;

class AccountSessionSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            AccountSession::factory()->create();
        }
    }
}
