<?php

namespace App\Http\Requests\Settings;

use App\Enums\ChangeNews;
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
            // So are the messages about a changed session or group.
            'session_change' => ['sometimes', 'boolean'],
            'group_change' => ['required_with:session_change', 'boolean'],
            'change_templates' => ['sometimes', 'array'],
            ...$this->changeTemplateRules(),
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
            ...collect(ChangeNews::cases())->mapWithKeys(fn (ChangeNews $news): array => ['change_templates.'.$news->value => $news->label()])->all(),
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function changeTemplateRules(): array
    {
        $rules = [];

        foreach (ChangeNews::cases() as $news) {
            $rules['change_templates.'.$news->value] = ['nullable', 'string', 'max:1000', new KnownPlaceholders($news->placeholders())];
        }

        return $rules;
    }

    /**
     * The switches and texts of the change messages, or null when the form did not send them.
     *
     * @return array{session_change: bool, group_change: bool, templates: array<string, string|null>}|null
     */
    public function changes(): ?array
    {
        if (! $this->has('session_change')) {
            return null;
        }

        return [
            'session_change' => $this->boolean('session_change'),
            'group_change' => $this->boolean('group_change'),
            'templates' => (array) $this->validated('change_templates', []),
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
