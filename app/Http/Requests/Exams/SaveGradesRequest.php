<?php

namespace App\Http\Requests\Exams;

use App\Models\Exam;
use App\Rules\Exams\GradedStudentsOnRoster;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveGradesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Exam $exam */
        $exam = $this->route('exam');

        return [
            'notify' => ['sometimes', 'boolean'],
            'grades' => ['required', 'array', new GradedStudentsOnRoster($exam)],
            'grades.*' => ['nullable', 'numeric', 'min:0', 'max:'.$exam->max_score, 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'grades' => __('exams.attributes.grades'),
            'grades.*' => __('exams.attributes.grade'),
        ];
    }

    /**
     * @return array<int|string, string|int|float|null>
     */
    public function scores(): array
    {
        /** @var array<int|string, string|int|float|null> $grades */
        $grades = $this->validated('grades');

        return $grades;
    }

    /**
     * Whether to prepare the grade messages for the guardians; yes unless the form says no.
     */
    public function notify(): bool
    {
        return (bool) ($this->validated('notify') ?? true);
    }
}
