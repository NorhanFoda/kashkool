<?php

namespace App\Queries\Groups;

use App\Enums\GroupStatus;
use App\Models\Group;
use Illuminate\Database\Eloquent\Collection;

/**
 * Groups for a select: just what a form needs to pick one.
 */
final class GroupOptionsQuery
{
    /**
     * @param  bool  $activeOnly  Leave out the stopped groups, for a form that enrolls a student.
     * @return Collection<int, Group>
     */
    public function __invoke(bool $activeOnly = false): Collection
    {
        return Group::query()
            ->select(['id', 'name', 'fee_type', 'fee_amount'])
            ->when($activeOnly, fn ($query) => $query->where('status', GroupStatus::ACTIVE))
            ->orderBy('name')
            ->get();
    }
}
