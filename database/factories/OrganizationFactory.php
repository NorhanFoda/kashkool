<?php

namespace Database\Factories;

use App\Enums\OrganizationType;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'type' => OrganizationType::CENTER,
            'phone' => '+2010'.fake()->numerify('########'),
            'settings' => null,
        ];
    }

    /**
     * A center that is subscribed, as every real center is: a trial that started today on the default plan.
     * Tests that open center screens need it, because a center without a running trial or paid month is locked.
     */
    public function withTrial(int $days = 14): static
    {
        return $this->afterCreating(function (Organization $organization) use ($days): void {
            $plan = Plan::query()->where('is_default', true)->first() ?? Plan::factory()->default()->create();

            // Starts two years back so tests that travel in time stay inside the period.
            Subscription::factory()->trial($days)->between(today()->subYears(2)->toDateString(), today()->addDays($days)->toDateString())->create([
                'organization_id' => $organization->id,
                'plan_id' => $plan->id,
            ]);
        });
    }
}
