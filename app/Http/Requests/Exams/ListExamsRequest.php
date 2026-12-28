<?php

namespace App\Http\Requests\Exams;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListExamsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'group_id' => ['nullable', 'integer'],
        ];
    }

    public function groupId(): ?int
    {
        $id = $this->validated('group_id');

        return $id === null ? null : (int) $id;
    }
}
