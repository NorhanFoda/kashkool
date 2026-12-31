<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * A paid period that started today.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'plan_id' => Plan::factory(),
            'status' => SubscriptionStatus::ACTIVE,
            'price' => 20000,
            'billing_day' => today()->day,
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addMonthNoOverflow()->toDateString(),
        ];
    }

    /**
     * A trial of 14 days that started today.
     */
    public function trial(int $days = 14): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::TRIAL,
            'price' => 0,
            'billing_day' => null,
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays($days)->toDateString(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => SubscriptionStatus::CANCELLED, 'cancelled_at' => now()]);
    }

    /**
     * A period that covers the given dates (Y-m-d).
     */
    public function between(string $startsAt, string $endsAt): static
    {
        return $this->state(fn (): array => ['starts_at' => $startsAt, 'ends_at' => $endsAt]);
    }
}
