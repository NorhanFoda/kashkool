<?php

namespace App\Queries\Groups;

use App\Models\Group;
use Illuminate\Database\Eloquent\Collection;

/**
 * Groups for a select: just what a form needs to pick one.
 */
final class GroupOptionsQuery
{
    /**
     * @return Collection<int, Group>
     */
    public function __invoke(): Collection
    {
        return Group::query()
            ->select(['id', 'name', 'fee_type', 'fee_amount'])
            ->orderBy('name')
            ->get();
    }
}
