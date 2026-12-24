<?php

namespace Database\Factories;

use App\Models\AccountReceipt;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AccountReceipt> */
class AccountReceiptFactory extends Factory
{
    /** @return array<string,mixed> */
    public function definition(): array
    {
        return ['subscription_id' => Subscription::factory(), 'branch_id' => fn (array $attributes) => Subscription::findOrFail($attributes['subscription_id'])->branch_id, 'paid_on' => today(), 'amount' => 100, 'payment_mode' => 'CH', 'kind' => 'payment', 'data' => []];
    }
}
