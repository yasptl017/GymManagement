<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Support\EnquiryOptions;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnquiryFollowUp>
 */
class EnquiryFollowUpFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'type' => 'enquiry',
            'response' => 'follow_up_again',
            'convertibility' => fake()->randomElement(['hot', 'warm', 'cold']),
            'contact_type' => fake()->randomElement(EnquiryOptions::keys('contact_type')),
            'next_followup_date' => fake()->dateTimeBetween('now', '+14 days'),
            'comment' => fake()->randomElement(EnquiryOptions::keys('quick_message')),
        ];
    }
}
