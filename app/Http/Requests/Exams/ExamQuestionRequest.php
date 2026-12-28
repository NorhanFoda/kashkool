<?php

namespace App\Http\Requests\Exams;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Adds or changes a question of an exam. The texts arrive as rich text and are cleaned before they are stored.
 */
class ExamQuestionRequest extends FormRequest
{
    private const int MAX_TEXT_LENGTH = 10000;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:'.self::MAX_TEXT_LENGTH],
            'answer' => ['nullable', 'string', 'max:'.self::MAX_TEXT_LENGTH],
            'points' => ['required', 'numeric', 'min:0.01', 'max:1000', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'question' => __('exams.attributes.question'),
            'answer' => __('exams.attributes.answer'),
            'points' => __('exams.attributes.points'),
        ];
    }
}
