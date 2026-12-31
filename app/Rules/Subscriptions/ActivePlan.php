<?php

namespace App\Rules\Subscriptions;

use App\Models\Plan;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The value is the id of a plan that is switched on.
 */
class ActivePlan implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = is_numeric($value) && Plan::query()->whereKey((int) $value)->where('is_active', true)->exists();

        if (! $exists) {
            $fail('subscriptions.invalid_plan')->translate();
        }
    }
}
