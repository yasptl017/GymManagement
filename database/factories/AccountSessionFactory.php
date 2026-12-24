<?php

namespace Database\Factories;

use App\Models\AccountSession;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AccountSession> */
class AccountSessionFactory extends Factory
{
    /** @return array<string,mixed> */
    public function definition(): array
    {
        return ['subscription_id' => Subscription::factory(), 'branch_id' => fn (array $attributes) => Subscription::findOrFail($attributes['subscription_id'])->branch_id, 'recorded_at' => now(), 'attended' => true, 'activity' => 'Training'];
    }
}
