<?php

namespace Database\Factories;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product' => 'admin-dashboard',
            'module' => 'Memberships',
            'question' => 'How to '.fake()->words(4, true).'?',
            'answer' => "1. Go to Memberships.\n2. Click on Save.",
            'video_url' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    /**
     * An FAQ hidden from gyms.
     */
    public function hidden(): static
    {
        return $this->state(['is_active' => false]);
    }
}
