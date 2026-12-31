<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListOrganizationsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'subscription' => ['nullable', Rule::in(['all', 'trial', 'active', 'expired', 'none', 'suspended'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'q' => __('organizations.attributes.search'),
        ];
    }

    public function search(): string
    {
        return trim((string) $this->validated('q'));
    }

    public function subscription(): string
    {
        return (string) ($this->validated('subscription') ?? 'all');
    }
}
