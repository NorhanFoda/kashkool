<?php

namespace App\Queries\Sessions;

use App\Enums\AttendanceStatus;
use App\Models\ClassSession;
use Illuminate\Database\Eloquent\Collection;

/**
 * The sessions of one day across all groups, with their attendance counts.
 */
final class ListSessionsByDayQuery
{
    /**
     * @return Collection<int, ClassSession>
     */
    public function __invoke(string $date): Collection
    {
        return ClassSession::query()
            ->with('group:id,name')
            ->whereDate('date', $date)
            ->withCount([
                'attendances as present_count' => fn ($query) => $query->where('status', AttendanceStatus::PRESENT),
                'attendances as absent_count' => fn ($query) => $query->where('status', AttendanceStatus::ABSENT),
                'attendances as late_count' => fn ($query) => $query->where('status', AttendanceStatus::LATE),
            ])
            ->orderBy('start_time')
            ->get();
    }
}
