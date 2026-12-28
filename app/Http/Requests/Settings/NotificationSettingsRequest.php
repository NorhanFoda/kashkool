<?php

namespace App\Http\Requests\Settings;

use App\Models\Message;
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
            // The payment reminder fields are optional: a form that does not send them leaves them as they are.
            'payment_reminder' => ['sometimes', 'boolean'],
            'reminder_before_days' => ['required_with:payment_reminder', 'integer', 'min:0', 'max:14'],
            'reminder_after_days' => ['required_with:payment_reminder', 'integer', 'min:0', 'max:30'],
            'payment_reminder_template' => ['nullable', 'string', 'max:1000', new KnownPlaceholders(Message::REMINDER_PLACEHOLDERS)],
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
            'payment_reminder_template' => __('messages.attributes.payment_reminder_template'),
            'reminder_before_days' => __('messages.attributes.reminder_before_days'),
            'reminder_after_days' => __('messages.attributes.reminder_after_days'),
        ];
    }

    /**
     * The payment reminder settings, or null when the form did not send them.
     *
     * @return array{enabled: bool, before_days: int, after_days: int, template: string|null}|null
     */
    public function reminders(): ?array
    {
        if (! $this->has('payment_reminder')) {
            return null;
        }

        return [
            'enabled' => $this->boolean('payment_reminder'),
            'before_days' => (int) $this->validated('reminder_before_days'),
            'after_days' => (int) $this->validated('reminder_after_days'),
            'template' => $this->validated('payment_reminder_template'),
        ];
    }
}
