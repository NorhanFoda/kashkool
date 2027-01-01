<?php

namespace App\Http\Requests\Students;

use App\Rules\Students\GroupExists;
use App\Rules\Students\GroupIsActive;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EnrollStudentRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'group_id' => ['required', 'integer', new GroupExists, new GroupIsActive],
            'custom_fee' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'group_id' => __('students.attributes.group'),
            'custom_fee' => __('students.attributes.custom_fee'),
        ];
    }
}
