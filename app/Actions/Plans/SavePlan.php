<?php

namespace App\Actions\Plans;

use App\Models\Plan;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a plan. The price arrives in pounds and is stored in piasters. Exactly one plan is the
 * default: making one the default takes it from the previous one, and the very first plan is the default.
 */
class SavePlan
{
    /**
     * @param  array<string, mixed>  $data  The validated plan fields (name, description, price in pounds, trial_days, limits, flags, sort_order).
     */
    public function handle(array $data, ?Plan $plan = null): Plan
    {
        return DB::transaction(function () use ($data, $plan): Plan {
            $attributes = [
                ...$data,
                'price' => (int) round((float) $data['price'] * 100),
                'student_limit' => $data['student_limit'] ?? null,
                'group_limit' => $data['group_limit'] ?? null,
            ];

            $plan ??= new Plan;
            $plan->fill($attributes);

            if (! Plan::query()->where('is_default', true)->whereKeyNot($plan->id ?? 0)->exists()) {
                $plan->is_default = true;
            }

            if ($plan->is_default) {
                Plan::query()->where('is_default', true)->whereKeyNot($plan->id ?? 0)->update(['is_default' => false]);
            }

            $plan->save();

            return $plan;
        });
    }
}
