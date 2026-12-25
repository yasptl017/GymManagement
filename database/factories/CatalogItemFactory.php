<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\CatalogItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogItem>
 */
class CatalogItemFactory extends Factory
{
    /**
     * A workout plan; use kind() for the other lists.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'kind' => 'workout-plans',
            'name' => ucfirst(fake()->words(2, true)),
            'is_active' => true,
            'is_public' => false,
            'data' => ['goal' => 'Muscle Gain', 'level' => 'Beginner', 'days' => '6'],
        ];
    }

    /**
     * An item of the given catalogue list.
     *
     * @param  array<string, mixed>  $data
     */
    public function kind(string $kind, array $data = []): static
    {
        return $this->state(['kind' => $kind, 'data' => $data]);
    }

    /**
     * A deactivated (or, for verified lists, unverified) item.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
