<?php

namespace App\Queries\Payments;

use App\Models\Charge;

/**
 * How much is overdue in the whole center, and in how many charges.
 */
final class OverdueSummaryQuery
{
    /**
     * @return array{total: int, count: int} The total is in piasters.
     */
    public function __invoke(): array
    {
        $row = Charge::query()
            ->overdue()
            ->selectRaw('count(*) as charges_count, coalesce(sum(charges.amount - '.Charge::SETTLED_SQL.'), 0) as balance_total')
            ->toBase()
            ->first();

        return [
            'total' => (int) ($row->balance_total ?? 0),
            'count' => (int) ($row->charges_count ?? 0),
        ];
    }
}
