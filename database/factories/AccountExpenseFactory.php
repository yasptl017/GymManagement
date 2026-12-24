<?php

namespace Database\Factories;

use App\Models\AccountExpense;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AccountExpense> */
class AccountExpenseFactory extends Factory
{
    /** @return array<string,mixed> */
    public function definition(): array
    {
        return ['branch_id' => Branch::factory(), 'title' => 'Electricity', 'category' => '2', 'expense_date' => today(), 'payment_mode' => 'CH', 'principal' => 100, 'tax' => 18, 'total' => 118, 'note' => 'Monthly electricity bill'];
    }
}
