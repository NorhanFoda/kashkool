<?php

namespace App\Rules\Discounts;

use App\Models\PlanDiscount;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The value is a plan price in pounds higher than every discount of the plan that runs now or later, so a
 * discount never costs more than the plan itself.
 */
class AboveActiveDiscounts implements ValidationRule
{
    public function __construct(private readonly int $planId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $highest = PlanDiscount::query()
            ->where('plan_id', $this->planId)
            ->where('is_active', true)
            ->where('ends_at', '>=', today()->toDateString())
            ->max('price');

        if ($highest !== null && is_numeric($value) && (int) round((float) $value * 100) <= (int) $highest) {
            $fail('discounts.plan_price_not_above')->translate(['price' => (int) $highest / 100]);
        }
    }
}
