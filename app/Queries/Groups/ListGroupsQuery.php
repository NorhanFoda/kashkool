<?php

namespace App\Queries\Groups;

use App\Enums\SessionStatus;
use App\Models\Group;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * The groups list: every group of the organization with its weekly slots, its students count and the
 * date of its next planned session.
 */
final class ListGroupsQuery
{
    /**
     * @return Collection<int, Group>
     */
    public function __invoke(): Collection
    {
        return Group::query()
            ->with('schedules')
            ->withCount('enrollments')
            ->withMin(['classSessions as next_session_date' => fn ($query) => $query
                ->where('status', SessionStatus::SCHEDULED)
                ->where('date', '>=', Carbon::today()->toDateString()),
            ], 'date')
            ->orderBy('name')
            ->get();
    }
}
