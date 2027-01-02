<?php

namespace App\Http\Requests\Plans;

use App\Models\Plan;
use App\Rules\Discounts\AboveActiveDiscounts;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Only the super admin manages plans.
 */
class PlanRequest extends FormRequest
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
        /** @var Plan|null $plan */
        $plan = $this->route('plan');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('plans', 'name')->ignore($plan?->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000', 'decimal:0,2', ...($plan === null ? [] : [new AboveActiveDiscounts($plan->id)])],
            'trial_days' => ['required', 'integer', 'between:0,365'],
            'student_limit' => ['nullable', 'integer', 'between:1,100000'],
            'group_limit' => ['nullable', 'integer', 'between:1,100000'],
            'is_active' => ['required', 'boolean'],
            'is_default' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'between:0,9999'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->boolean('is_default') && ! $this->boolean('is_active')) {
                    $validator->errors()->add('is_active', __('plans.default_must_be_active'));
                }

                /** @var Plan|null $plan */
                $plan = $this->route('plan');

                if ($plan?->is_default && ! $this->boolean('is_default')) {
                    $validator->errors()->add('is_default', __('plans.keep_one_default'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('plans.attributes.name'),
            'description' => __('plans.attributes.description'),
            'price' => __('plans.attributes.price'),
            'trial_days' => __('plans.attributes.trial_days'),
            'student_limit' => __('plans.attributes.student_limit'),
            'group_limit' => __('plans.attributes.group_limit'),
            'sort_order' => __('plans.attributes.sort_order'),
        ];
    }
}
