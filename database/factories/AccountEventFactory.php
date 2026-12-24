<?php

namespace Database\Factories;

use App\Models\AccountEvent;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AccountEvent> */
class AccountEventFactory extends Factory
{
    /** @return array<string,mixed> */
    public function definition(): array
    {
        return ['subscription_id' => Subscription::factory(), 'branch_id' => fn (array $attributes) => Subscription::findOrFail($attributes['subscription_id'])->branch_id, 'kind' => 'freeze-register', 'occurred_on' => today(), 'data' => ['Freeze Days' => 3]];
    }
}
