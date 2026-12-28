<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\Group;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'group_id' => Group::factory(),
            'title' => fake()->words(2, true),
            'date' => today()->toDateString(),
            'max_score' => 20,
        ];
    }
}
