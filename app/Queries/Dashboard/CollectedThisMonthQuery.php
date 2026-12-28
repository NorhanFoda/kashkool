<?php

namespace App\Queries\Dashboard;

use App\Models\Payment;

/**
 * The money received in the current month (Africa/Cairo). Discounts are not money received, so they are left out.
 */
final class CollectedThisMonthQuery
{
    /**
     * @return int Piasters.
     */
    public function __invoke(): int
    {
        return (int) Payment::query()
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount');
    }
}
