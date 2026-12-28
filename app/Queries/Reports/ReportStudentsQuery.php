<?php

namespace App\Queries\Reports;

use App\Enums\StudentStatus;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * The students a monthly report is written for: active students, optionally only those enrolled in one group
 * at some point of the month, in name order.
 */
final class ReportStudentsQuery
{
    /**
     * @return Collection<int, Student>
     */
    public function __invoke(Carbon $month, ?int $groupId = null): Collection
    {
        return $this->builder($month, $groupId)->get();
    }

    /**
     * @return Builder<Student>
     */
    public function builder(Carbon $month, ?int $groupId = null): Builder
    {
        $start = $month->copy()->startOfMonth()->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();

        return Student::query()
            ->select(['students.id', 'students.organization_id', 'students.name'])
            ->where('students.status', StudentStatus::ACTIVE)
            ->when($groupId !== null, fn (Builder $query) => $query->whereHas('enrollments', fn ($enrollments) => $enrollments
                ->where('group_id', $groupId)
                ->whereDate('started_at', '<=', $end)
                ->where(fn ($period) => $period->whereNull('ended_at')->orWhereDate('ended_at', '>=', $start))))
            ->withCount('guardians')
            ->orderBy('students.name')
            ->orderBy('students.id');
    }
}
