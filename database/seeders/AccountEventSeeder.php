<?php

namespace Database\Seeders;

use App\Models\AccountEvent;
use Illuminate\Database\Seeder;

class AccountEventSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            AccountEvent::factory()->create();
        }
    }
}
