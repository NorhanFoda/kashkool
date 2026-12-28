<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamQuestion>
 */
class ExamQuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'exam_id' => Exam::factory(),
            'position' => 1,
            'question' => '<p>'.fake()->sentence().'</p>',
            'answer' => null,
            'points' => '2.00',
        ];
    }
}
