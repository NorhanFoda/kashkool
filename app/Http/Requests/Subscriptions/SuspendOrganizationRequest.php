<?php

namespace App\Http\Requests\Subscriptions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Only the super admin stops an account. The reason and the contact details are optional.
 */
class SuspendOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
            'contact' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason' => __('subscriptions.attributes.reason'),
            'contact' => __('subscriptions.attributes.contact'),
        ];
    }

    public function reason(): ?string
    {
        return $this->validated('reason');
    }

    public function contact(): ?string
    {
        return $this->validated('contact');
    }
}
