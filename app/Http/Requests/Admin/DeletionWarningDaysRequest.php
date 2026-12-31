<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Only the super admin sets how many days before a deletion the warning comes.
 */
class DeletionWarningDaysRequest extends FormRequest
{
    public const MAX_DAYS = 60;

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
            'days' => ['required', 'integer', 'min:1', 'max:'.self::MAX_DAYS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['days' => __('deletions.attributes.warning_days')];
    }

    public function days(): int
    {
        return (int) $this->validated('days');
    }
}
