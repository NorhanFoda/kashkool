<?php

namespace App\Rules\Discounts;

use App\Models\Plan;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The value is a price in pounds lower than the plan's price.
 */
class BelowPlanPrice implements ValidationRule
{
    public function __construct(private readonly int $planId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $plan = Plan::query()->find($this->planId);

        // A missing plan is reported by the rule of the plan field.
        if ($plan !== null && is_numeric($value) && (int) round((float) $value * 100) >= $plan->price) {
            $fail('discounts.not_below_plan_price')->translate(['price' => $plan->price / 100]);
        }
    }
}
