<?php

namespace App\Queries\Payments;

use App\Enums\OverdueAge;
use App\Enums\OverdueSort;
use App\Models\Charge;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Unpaid charges whose due date has passed, optionally of one group and of one age band, biggest balance
 * or longest overdue first.
 */
final class OverdueChargesQuery
{
    /**
     * @return LengthAwarePaginator<int, Charge>
     */
    public function __invoke(?int $groupId = null, OverdueAge $age = OverdueAge::ALL, OverdueSort $sort = OverdueSort::AMOUNT): LengthAwarePaginator
    {
        [$from, $to] = $age->days();

        return Charge::query()
            ->overdue()
            ->with(['enrollment.student:id,name', 'enrollment.group:id,name'])
            ->withSum('payments as paid_amount', 'amount')
            ->withSum('payments as discount_amount', 'discount')
            ->when($groupId, fn ($query, int $id) => $query->whereHas('enrollment', fn ($enrollment) => $enrollment->where('group_id', $id)))
            // N days late means a due date N days before today: the longest overdue has the smallest date.
            ->when($from !== null, fn ($query) => $query->whereDate('charges.due_date', '<=', today()->subDays((int) $from)->toDateString()))
            ->when($to !== null, fn ($query) => $query->whereDate('charges.due_date', '>=', today()->subDays((int) $to)->toDateString()))
            ->when($sort === OverdueSort::AMOUNT, fn ($query) => $query->orderByBalance()->orderBy('charges.due_date'))
            ->when($sort === OverdueSort::DAYS, fn ($query) => $query->orderBy('charges.due_date')->orderByBalance())
            ->orderBy('charges.id')
            ->paginate(20)
            ->withQueryString();
    }
}
