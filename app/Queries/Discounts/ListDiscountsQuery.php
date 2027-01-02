<?php

namespace App\Queries\Discounts;

use App\Models\PlanDiscount;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every discount with its plan, the latest first.
 */
final class ListDiscountsQuery
{
    /**
     * @return Collection<int, PlanDiscount>
     */
    public function __invoke(): Collection
    {
        return PlanDiscount::query()->with('plan:id,name,price')->orderByDesc('starts_at')->orderByDesc('id')->get();
    }
}
