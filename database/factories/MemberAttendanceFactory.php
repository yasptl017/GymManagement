<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\MemberAttendance;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MemberAttendance> */
class MemberAttendanceFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'enquiry_id' => fn (array $attributes) => Enquiry::factory()->create(['branch_id' => $attributes['branch_id']])->id,
            'checked_in_at' => today()->setTime(8, 0),
            'checked_out_at' => today()->setTime(9, 0),
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes): array => ['checked_out_at' => null]);
    }
}
