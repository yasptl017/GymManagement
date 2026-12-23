<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\CenterAnnouncement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CenterAnnouncement> */
class CenterAnnouncementFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['branch_id' => Branch::factory(), 'kind' => 'notices', 'title' => fake()->sentence(4), 'description' => fake()->paragraph(), 'audience' => 'customer', 'is_active' => true];
    }
}
