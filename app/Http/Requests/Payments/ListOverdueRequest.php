<?php

namespace App\Http\Requests\Payments;

use App\Enums\OverdueAge;
use App\Enums\OverdueSort;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListOverdueRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'group_id' => ['nullable', 'integer'],
            'age' => ['nullable', 'string'],
            'sort' => ['nullable', 'string'],
        ];
    }

    public function groupId(): ?int
    {
        $id = $this->validated('group_id');

        return $id === null ? null : (int) $id;
    }

    public function age(): OverdueAge
    {
        return OverdueAge::tryFrom((string) $this->validated('age')) ?? OverdueAge::ALL;
    }

    public function sort(): OverdueSort
    {
        return OverdueSort::tryFrom((string) $this->validated('sort')) ?? OverdueSort::AMOUNT;
    }
}
