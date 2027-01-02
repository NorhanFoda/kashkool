<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\PlanDiscount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanDiscount>
 */
class PlanDiscountFactory extends Factory
{
    /**
     * A discount that runs today for three months of subscription.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'price' => 15000,
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays(10)->toDateString(),
            'months' => 3,
            'is_active' => true,
        ];
    }

    public function stopped(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    /**
     * A discount between the given days (Y-m-d).
     */
    public function between(string $startsAt, string $endsAt): static
    {
        return $this->state(fn (): array => ['starts_at' => $startsAt, 'ends_at' => $endsAt]);
    }
}
