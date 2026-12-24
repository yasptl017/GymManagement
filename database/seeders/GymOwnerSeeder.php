<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\TrainerOptions;
use Illuminate\Database\Seeder;

class GymOwnerSeeder extends Seeder
{
    /**
     * Create a demo gym owner with a gym, three branches, two trainers (with profiles) and a staff member for local development.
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
            ['name' => 'Shubh Raval', 'email' => 'shubh.trainer@example.com', 'role' => UserRole::Trainer, 'mobile' => '9328529238', 'employee_type' => 'general_trainer'],
            ['name' => 'Prince Yogi', 'email' => 'prince.trainer@example.com', 'role' => UserRole::Trainer, 'mobile' => '8401307762', 'employee_type' => 'head_trainer'],
            ['name' => 'Yogesh Zala', 'email' => 'yogesh.staff@example.com', 'role' => UserRole::Staff, 'mobile' => '9824012345', 'employee_type' => 'receptionist'],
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

            if ($member['role'] === UserRole::Trainer && ! $user->trainerProfile()->exists()) {
                [$firstName, $lastName] = explode(' ', $member['name'], 2);

                $profile = $user->trainerProfile()->make([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'mobile' => $member['mobile'],
                    'date_of_birth' => '2002-07-27',
                    'gender' => 'male',
                    'experience_years' => 4,
                    'employee_type' => $member['employee_type'],
                    'working_hours' => ['monday' => [['from' => '06:00', 'to' => '10:00'], ['from' => '17:00', 'to' => '21:00']]],
                    'categories' => ['weight_training', 'personal_training'],
                    'app_permissions' => TrainerOptions::defaultPermissions(),
                    'city' => 'Ahmedabad',
                    'country' => 'India',
                ]);
                $profile->branch_id = $gym->branches()->orderBy('id')->value('id');
                $profile->save();
            }

            if ($member['role'] === UserRole::Staff && ! $user->staffProfile()->exists()) {
                [$firstName, $lastName] = explode(' ', $member['name'], 2);

                $user->staffProfile()->create([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'mobile' => $member['mobile'],
                    'date_of_birth' => '1997-01-15',
                    'gender' => 'male',
                    'employee_type' => $member['employee_type'],
                    'allow_discounting' => true,
                    'working_hours' => ['monday' => [['from' => '09:00', 'to' => '18:00']]],
                    'city' => 'Ahmedabad',
                    'country' => 'India',
                ])->branches()->sync($gym->branches()->pluck('id'));
            }
        }
    }
}
