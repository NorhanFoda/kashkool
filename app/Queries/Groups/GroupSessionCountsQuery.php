<?php

namespace App\Queries\Groups;

use App\Models\Group;

/**
 * How many sessions a group has in each status, in one grouped query.
 */
final class GroupSessionCountsQuery
{
    /**
     * @return array<string, int> Keyed by session status value; statuses with no sessions are absent.
     */
    public function __invoke(Group $group): array
    {
        $counts = [];

        foreach ($group->classSessions()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->get() as $row) {
            $counts[(string) $row->status] = (int) $row->total;
        }

        return $counts;
    }
}
