<?php

namespace App\Rules\Exams;

use App\Models\Exam;
use App\Models\Grade;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The maximum score of an exam cannot go below a grade it already has.
 */
final class MaxScoreCoversGrades implements ValidationRule
{
    public function __construct(private readonly ?Exam $exam) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->exam === null || ! is_numeric($value)) {
            return;
        }

        if (Grade::query()->where('exam_id', $this->exam->id)->where('score', '>', $value)->exists()) {
            $fail(__('exams.max_below_grades'));
        }
    }
}
