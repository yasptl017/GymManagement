<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\ClassBooking;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ClassBooking>
 */
class ClassBookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_id' => Batch::factory(),
            'branch_id' => fn (array $attributes) => Batch::findOrFail($attributes['batch_id'])->branch_id,
            'enquiry_id' => fn (array $attributes) => Enquiry::factory()->state(['branch_id' => $attributes['branch_id']]),
            'class_date' => today(),
            'status' => 'booked',
            'token' => Str::upper(Str::random(8)),
        ];
    }
}
