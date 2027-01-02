<?php

namespace App\Actions\Discounts;

use App\Models\PlanDiscount;

/**
 * Stops a discount or turns it on again. Stopping only keeps new subscribers out; the ones who have it keep it.
 */
class ToggleDiscount
{
    /**
     * Returns why the discount cannot be turned on ("overlap" or "price"), or null when it was switched.
     */
    public function handle(PlanDiscount $discount): ?string
    {
        if (! $discount->is_active) {
            $overlaps = PlanDiscount::query()
                ->overlapping($discount->plan_id, $discount->starts_at->toDateString(), $discount->ends_at->toDateString(), $discount->id)
                ->exists();

            if ($overlaps) {
                return 'overlap';
            }

            // The plan may have become cheaper while the discount was off.
            if ($discount->price >= $discount->plan->price) {
                return 'price';
            }
        }

        $discount->update(['is_active' => ! $discount->is_active]);

        return null;
    }
}
