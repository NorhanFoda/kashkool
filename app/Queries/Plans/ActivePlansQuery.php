<?php

namespace App\Queries\Plans;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Collection;

/**
 * The plans that can be sold, in the order the product owner chose.
 */
final class ActivePlansQuery
{
    /**
     * @return Collection<int, Plan>
     */
    public function __invoke(): Collection
    {
        return Plan::query()->with('runningDiscount')->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }
}
