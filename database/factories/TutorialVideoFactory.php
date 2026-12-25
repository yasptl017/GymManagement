<?php

namespace Database\Factories;

use App\Models\TutorialVideo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TutorialVideo>
 */
class TutorialVideoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'How to '.fake()->words(4, true).'?',
            'description' => fake()->sentence(),
            'video_url' => 'https://www.youtube.com/watch?v='.fake()->regexify('[A-Za-z0-9_-]{11}'),
            'category' => 'software',
            'tags' => ['Gym'],
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    /**
     * A video hidden from gyms.
     */
    public function hidden(): static
    {
        return $this->state(['is_active' => false]);
    }
}
