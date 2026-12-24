<?php

namespace Database\Factories;

use App\Models\AccountPayroll;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AccountPayroll> */
class AccountPayrollFactory extends Factory
{
    /** @return array<string,mixed> */
    public function definition(): array
    {
        return ['branch_id' => Branch::factory(), 'user_id' => User::factory(), 'from_date' => today()->startOfMonth(), 'to_date' => today()->endOfMonth(), 'payable' => 1000, 'calculation' => ['user_id' => 1, 'name' => 'Employee', 'paid_days' => 30, 'present' => 25, 'absent' => 0, 'late' => 0, 'paid_leaves' => 0, 'holidays' => 5, 'basic' => 1000, 'base_salary' => 1000, 'pt_commission' => 0, 'sales_commission' => 0, 'bonus' => 0, 'deduction' => 0, 'payable' => 1000]];
    }
}
