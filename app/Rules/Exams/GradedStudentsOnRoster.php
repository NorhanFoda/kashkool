<?php

namespace App\Rules\Exams;

use App\Models\Exam;
use App\Models\Student;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Grades are keyed by student id, and every student must be on the exam's list (its group on its date).
 */
final class GradedStudentsOnRoster implements ValidationRule
{
    public function __construct(private readonly Exam $exam) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        $ids = array_keys($value);

        if (array_filter($ids, fn (int|string $id): bool => ! ctype_digit((string) $id)) !== []) {
            $fail(__('exams.students_invalid'));

            return;
        }

        $found = Student::query()->onRosterOfExam($this->exam)->whereKey($ids)->count();

        if ($found !== count($ids)) {
            $fail(__('exams.students_invalid'));
        }
    }
}
