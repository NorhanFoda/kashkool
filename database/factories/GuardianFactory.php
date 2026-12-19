<?php

namespace Database\Factories;

use App\Models\Guardian;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guardian>
 */
class GuardianFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->name(),
            'phone' => '+2010'.fake()->unique()->numerify('########'),
            'relation' => fake()->randomElement(['father', 'mother']),
            'opted_out_at' => null,
        ];
    }

    public function optedOut(): static
    {
        return $this->state(fn () => ['opted_out_at' => now()]);
    }
}
