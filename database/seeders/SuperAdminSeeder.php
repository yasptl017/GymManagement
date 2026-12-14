<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /**
     * Create the platform super admin account for local development.
     *
     * The password is only set when the account is first created, so re-seeding
     * never overwrites a password that has since been changed.
     */
    public function run(): void
    {
        $superAdmin = User::firstOrNew(['email' => 'admin@example.com']);

        if (! $superAdmin->exists) {
            $superAdmin->forceFill([
                'name' => 'Super Admin',
                'password' => 'password',
                'email_verified_at' => now(),
            ]);
        }

        $superAdmin->forceFill(['role' => UserRole::SuperAdmin])->save();
    }
}
