<?php

namespace App\Http\Requests\Exams;

use App\Models\Exam;
use App\Rules\Exams\MaxScoreCoversGrades;
use App\Rules\Students\GroupExists;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creates or changes an exam. The group is chosen when the exam is created and never changes afterwards.
 */
class ExamRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $exam = $this->route('exam');
        $exam = $exam instanceof Exam ? $exam : null;

        return [
            ...($exam === null ? ['group_id' => ['required', 'integer', new GroupExists]] : []),
            'title' => ['required', 'string', 'max:120'],
            'date' => ['required', Rule::date()->format('Y-m-d')],
            'max_score' => ['required', 'integer', 'min:1', 'max:1000', new MaxScoreCoversGrades($exam)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'group_id' => __('exams.attributes.group'),
            'title' => __('exams.attributes.title'),
            'date' => __('exams.attributes.date'),
            'max_score' => __('exams.attributes.max_score'),
        ];
    }
}
