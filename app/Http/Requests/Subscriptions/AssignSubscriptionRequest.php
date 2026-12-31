<?php

namespace App\Http\Requests\Subscriptions;

use App\Rules\Subscriptions\ActivePlan;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Only the super admin records subscriptions.
 */
class AssignSubscriptionRequest extends FormRequest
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
            'plan_id' => ['required', 'integer', new ActivePlan],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after:2019-12-31', 'before:2100-01-01'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'plan_id' => __('subscriptions.attributes.plan'),
            'starts_on' => __('subscriptions.attributes.starts_on'),
        ];
    }

    public function planId(): int
    {
        return (int) $this->validated('plan_id');
    }

    public function startsOn(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', (string) $this->validated('starts_on'))->startOfDay();
    }
}
