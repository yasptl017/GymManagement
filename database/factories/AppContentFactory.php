<?php
namespace Database\Factories;
use App\Models\AppContent;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<AppContent> */
class AppContentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['branch_id' => Branch::factory(), 'kind' => 'actions', 'name' => fake()->words(3, true), 'is_active' => true, 'ordering' => 0,
            'data' => ['icon' => 'wk.png', 'color' => '#6366f1', 'link' => 'FREE_WORKOUT', 'audience' => 'Both']];
    }
}
