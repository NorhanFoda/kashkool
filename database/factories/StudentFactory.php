<?php

namespace Database\Factories;

use App\Enums\StudentStatus;
use App\Models\Organization;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->name(),
            'notes' => null,
            'status' => StudentStatus::ACTIVE,
        ];
    }
}
