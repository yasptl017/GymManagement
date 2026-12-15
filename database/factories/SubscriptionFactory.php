<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * Define the model's default state: a paid one-month plan that started today.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'enquiry_id' => fn (array $attributes) => Enquiry::factory()->state(['branch_id' => $attributes['branch_id']]),
            'plan_name' => '1 MONTH',
            'invoice_date' => today(),
            'start_date' => today(),
            'end_date' => today()->addMonth()->subDay(),
            'total_price' => 2000,
            'paid_amount' => 2000,
            'payment_status' => 'paid',
        ];
    }

    /**
     * A subscription that runs between the given dates.
     */
    public function between(string $start, string $end): static
    {
        return $this->state(fn (array $attributes) => [
            'invoice_date' => $start,
            'start_date' => $start,
            'end_date' => $end,
        ]);
    }

    /**
     * A subscription that ended yesterday.
     */
    public function expired(): static
    {
        return $this->between(today()->subMonth()->toDateString(), today()->subDay()->toDateString());
    }

    /**
     * A subscription that has been replaced by a renewal.
     */
    public function used(): static
    {
        return $this->expired()->state(fn (array $attributes) => [
            'renewed_at' => Carbon::parse($attributes['end_date'])->addDay(),
        ]);
    }

    /**
     * A subscription with part of the price still owed.
     */
    public function partlyPaid(float $paid): static
    {
        return $this->state(fn (array $attributes) => [
            'paid_amount' => $paid,
            'payment_status' => 'pending',
        ]);
    }
}
