<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Enquiry;
use App\Support\EnquiryOptions;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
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
            'customer_first_name' => fake()->firstName(),
            'customer_last_name' => fake()->lastName(),
            'customer_email' => fake()->safeEmail(),
            'country_code' => '+91',
            'mobile' => fake()->numerify('98########'),
            'enquiry_date' => fake()->dateTimeBetween('-30 days'),
            'gender' => fake()->randomElement(EnquiryOptions::keys('gender')),
            'source_promotion' => fake()->randomElement(EnquiryOptions::keys('source_promotion')),
            'source_enquiry' => fake()->randomElement(EnquiryOptions::keys('source_enquiry')),
            'followup_stage' => 'tapped',
            'interested_in' => ['weight_training'],
            'city' => fake()->city(),
            'status' => 'open',
        ];
    }
}
