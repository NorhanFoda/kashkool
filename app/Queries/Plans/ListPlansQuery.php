<?php

namespace App\Queries\Plans;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every plan in the order the product owner chose.
 */
final class ListPlansQuery
{
    /**
     * @return Collection<int, Plan>
     */
    public function __invoke(): Collection
    {
        return Plan::query()->with('runningDiscount')->orderBy('sort_order')->orderBy('id')->get();
    }
}
