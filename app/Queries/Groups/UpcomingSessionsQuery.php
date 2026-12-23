<?php

namespace App\Queries\Groups;

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Group;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * The next planned sessions of a group, soonest first. Cancelled, moved and past sessions are left out.
 */
final class UpcomingSessionsQuery
{
    /**
     * @return Collection<int, ClassSession>
     */
    public function __invoke(Group $group, int $limit = 8): Collection
    {
        return $group->classSessions()
            ->where('status', SessionStatus::SCHEDULED)
            ->where('date', '>=', Carbon::today()->toDateString())
            ->orderBy('date')
            ->orderBy('start_time')
            ->limit($limit)
            ->get();
    }
}
