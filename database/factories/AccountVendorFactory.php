<?php

namespace Database\Factories;

use App\Models\AccountVendor;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AccountVendor> */
class AccountVendorFactory extends Factory
{
    /** @return array<string,mixed> */
    public function definition(): array
    {
        return ['branch_id' => Branch::factory(), 'name' => fake()->company(), 'contact_name' => fake()->name(), 'phone_one' => '9876543210', 'is_active' => true];
    }
}
