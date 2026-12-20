<?php

namespace Database\Factories;

use App\Enums\FeeType;
use App\Models\Group;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->words(2, true),
            'subject' => fake()->randomElement(['Math', 'Arabic', 'Science', 'English']),
            'level' => fake()->randomElement(['Grade 4', 'Grade 5', 'Grade 6']),
            'fee_type' => FeeType::MONTHLY,
            'fee_amount' => 20000,
            'due_day' => 1,
            'starts_on' => now()->toDateString(),
            'term_months' => 3,
        ];
    }

    public function perSession(): static
    {
        return $this->state(fn () => [
            'fee_type' => FeeType::PER_SESSION,
            'fee_amount' => 5000,
            'due_day' => null,
        ]);
    }
}
