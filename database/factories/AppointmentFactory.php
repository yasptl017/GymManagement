<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'status' => 'open',
            'purpose' => 'pt_session',
            'comments' => 'Upper body workout.',
            'appointment_date' => today(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'customer_code' => 'M-01101',
        ];
    }
}
