<?php

namespace App\Http\Requests\Subscriptions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListSubscriptionsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'trial', 'active', 'expired', 'cancelled'])],
        ];
    }

    public function search(): string
    {
        return trim((string) $this->validated('q'));
    }

    public function status(): string
    {
        return (string) ($this->validated('status') ?? 'all');
    }
}
