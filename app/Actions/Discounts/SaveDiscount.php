<?php

namespace App\Actions\Discounts;

use App\Models\PlanDiscount;

/**
 * Creates or updates a discount. The price arrives in pounds and is stored in piasters. Centers that already
 * subscribed keep what they got: their price and its end are copied to their own periods.
 */
class SaveDiscount
{
    /**
     * @param  array<string, mixed>  $data  The validated fields (plan_id when creating, price in pounds, starts_at, ends_at, months, is_active).
     */
    public function handle(array $data, ?PlanDiscount $discount = null): PlanDiscount
    {
        $discount ??= new PlanDiscount;
        $discount->fill([...$data, 'price' => (int) round((float) $data['price'] * 100)])->save();

        return $discount;
    }
}
