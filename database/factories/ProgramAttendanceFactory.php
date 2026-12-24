<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\Program;
use App\Models\ProgramAttendance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramAttendance>
 */
class ProgramAttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'program_id' => Program::factory(),
            'enquiry_id' => fn (array $attributes) => Enquiry::factory()->state(['branch_id' => Program::findOrFail($attributes['program_id'])->branch_id]),
            'attended_at' => now(),
        ];
    }
}
