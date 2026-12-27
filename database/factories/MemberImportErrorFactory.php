<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\MemberImportError;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MemberImportError> */
class MemberImportErrorFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'batch' => fake()->uuid(),
            'line' => 2,
            'row' => ['first_name' => fake()->firstName(), 'mobile' => '12'],
            'errors' => ['The mobile must be 10 digits.'],
        ];
    }
}
