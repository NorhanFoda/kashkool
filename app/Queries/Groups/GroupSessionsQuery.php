<?php

namespace App\Queries\Groups;

use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Group;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Every session of a group in every status, newest first, with its attendance counts and, for a postponed
 * one, the makeup that replaces it.
 */
final class GroupSessionsQuery
{
    /**
     * @return LengthAwarePaginator<int, ClassSession>
     */
    public function __invoke(Group $group, ?SessionStatus $status = null): LengthAwarePaginator
    {
        return $group->classSessions()
            ->with('makeup:id,rescheduled_from_id,date')
            ->withCount([
                'attendances as present_count' => fn ($query) => $query->where('status', AttendanceStatus::PRESENT),
                'attendances as absent_count' => fn ($query) => $query->where('status', AttendanceStatus::ABSENT),
                'attendances as late_count' => fn ($query) => $query->where('status', AttendanceStatus::LATE),
            ])
            ->when($status, fn ($query, SessionStatus $status) => $query->where('status', $status))
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->paginate(15)
            ->withQueryString();
    }
}
