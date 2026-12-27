<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\MemberFeedback;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MemberFeedback> */
class MemberFeedbackFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'branch_id' => fn (array $attributes): int => Enquiry::query()->findOrFail($attributes['enquiry_id'])->branch_id,
            'question' => 'How was your workout today?',
            'question_type' => 'rating',
            'rating' => fake()->numberBetween(1, 5),
            'answer' => null,
            'submitted_at' => now(),
        ];
    }

    /** A written answer instead of a rating. */
    public function text(): static
    {
        return $this->state(['question' => 'Anything we can improve?', 'question_type' => 'text', 'rating' => null, 'answer' => fake()->sentence()]);
    }
}
