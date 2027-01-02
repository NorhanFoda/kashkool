<?php

namespace App\Http\Requests\Discounts;

use App\Models\PlanDiscount;
use App\Rules\Discounts\BelowPlanPrice;
use App\Rules\Discounts\NoOverlappingDiscount;
use App\Rules\Subscriptions\ActivePlan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Only the super admin manages discounts. The plan is chosen once, when the discount is created.
 */
class DiscountRequest extends FormRequest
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
        /** @var PlanDiscount|null $discount */
        $discount = $this->route('discount');
        $planId = $discount === null ? $this->integer('plan_id') : $discount->plan_id;

        return [
            ...($discount === null ? ['plan_id' => ['bail', 'required', 'integer', new ActivePlan]] : []),
            'price' => ['bail', 'required', 'numeric', 'min:0', 'decimal:0,2', new BelowPlanPrice($planId)],
            'starts_at' => [
                'bail', 'required', 'date_format:Y-m-d', 'after:2019-12-31', 'before:2100-01-01',
                // A discount that is off can share its days with another one.
                ...($this->boolean('is_active') ? [new NoOverlappingDiscount($planId, $this->string('ends_at')->toString(), $discount?->id)] : []),
            ],
            'ends_at' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:starts_at', 'before:2100-01-01'],
            'months' => ['required', 'integer', 'between:1,60'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'plan_id' => __('discounts.attributes.plan'),
            'price' => __('discounts.attributes.price'),
            'starts_at' => __('discounts.attributes.starts_at'),
            'ends_at' => __('discounts.attributes.ends_at'),
            'months' => __('discounts.attributes.months'),
        ];
    }
}
