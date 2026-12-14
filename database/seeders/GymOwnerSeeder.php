<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class GymOwnerSeeder extends Seeder
{
    /**
     * Create a demo gym owner with a gym, three branches, two trainers and a staff member for local development.
     *
     * The password is only set when the account is first created, so re-seeding
     * never overwrites a password that has since been changed.
     */
    public function run(): void
    {
        $owner = User::firstOrNew(['email' => 'owner@example.com']);

        if (! $owner->exists) {
            $owner->forceFill([
                'name' => 'Rahul Mehta',
                'password' => 'password',
                'email_verified_at' => now(),
            ]);
        }

        $owner->forceFill(['role' => UserRole::GymOwner])->save();

        $gym = $owner->gym()->firstOrCreate([], [
            'name' => 'Iron Pulse Fitness',
            'email' => 'hello@ironpulse.test',
            'phone' => '+91 98250 11223',
        ]);

        $branches = [
            ['name' => 'Satellite', 'city' => 'Ahmedabad', 'address' => '12 Shyamal Cross Road', 'phone' => '+91 98250 11224', 'is_active' => true],
            ['name' => 'Bodakdev', 'city' => 'Ahmedabad', 'address' => '4th Floor, Titanium Square', 'phone' => '+91 98250 11225', 'is_active' => true],
            ['name' => 'Vesu', 'city' => 'Surat', 'address' => 'VIP Road, Opp. City Mall', 'phone' => '+91 98250 11226', 'is_active' => true],
        ];

        foreach ($branches as $branch) {
            $gym->branches()->firstOrCreate(['name' => $branch['name']], $branch);
        }

        $team = [
            ['name' => 'Shubh Raval', 'email' => 'shubh.trainer@example.com', 'role' => UserRole::Trainer],
            ['name' => 'Prince Yogi', 'email' => 'prince.trainer@example.com', 'role' => UserRole::Trainer],
            ['name' => 'Yogesh Zala', 'email' => 'yogesh.staff@example.com', 'role' => UserRole::Staff],
        ];

        foreach ($team as $member) {
            $user = User::firstOrNew(['email' => $member['email']]);

            if (! $user->exists) {
                $user->forceFill([
                    'name' => $member['name'],
                    'password' => 'password',
                    'email_verified_at' => now(),
                ]);
            }

            $user->forceFill(['role' => $member['role'], 'gym_id' => $gym->id])->save();
        }
    }
}
