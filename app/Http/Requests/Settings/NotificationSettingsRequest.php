<?php

namespace App\Http\Requests\Settings;

use App\Rules\Messages\KnownPlaceholders;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Notification settings belong to the owner: an assistant can neither see nor change them.
 */
class NotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isOwner();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isMethod('GET')) {
            return [];
        }

        return [
            'absence' => ['required', 'boolean'],
            'lateness' => ['required', 'boolean'],
            'absence_template' => ['nullable', 'string', 'max:1000', new KnownPlaceholders],
            'lateness_template' => ['nullable', 'string', 'max:1000', new KnownPlaceholders],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'absence_template' => __('messages.attributes.absence_template'),
            'lateness_template' => __('messages.attributes.lateness_template'),
        ];
    }
}
