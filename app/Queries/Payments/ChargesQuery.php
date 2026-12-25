<?php

namespace App\Queries\Payments;

use App\Enums\ChargeFilter;
use App\Models\Charge;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The charges of the center with what was paid against each one. Open charges come oldest due date first,
 * settled ones newest first.
 */
final class ChargesQuery
{
    /**
     * @return LengthAwarePaginator<int, Charge>
     */
    public function __invoke(ChargeFilter $filter = ChargeFilter::OPEN): LengthAwarePaginator
    {
        return Charge::query()
            ->with(['enrollment.student:id,name', 'enrollment.group:id,name'])
            ->withSum('payments as paid_amount', 'amount')
            ->withSum('payments as discount_amount', 'discount')
            ->when($filter === ChargeFilter::OPEN, fn ($query) => $query->unsettled()->orderBy('due_date'))
            ->when($filter !== ChargeFilter::OPEN, fn ($query) => $query->orderByDesc('due_date'))
            ->when($filter === ChargeFilter::SETTLED, fn ($query) => $query->settled())
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();
    }
}
