<?php

namespace App\Http\Requests\Payments;

use App\Enums\ChargeFilter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListChargesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'filter' => ['nullable', 'string'],
        ];
    }

    /**
     * Open charges unless another known filter was asked for.
     */
    public function filter(): ChargeFilter
    {
        return ChargeFilter::tryFrom((string) $this->validated('filter')) ?? ChargeFilter::OPEN;
    }
}
