<?php

namespace App\Queries\Dashboard;

use App\Enums\AttendanceStatus;
use App\Enums\StudentStatus;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;

/**
 * Active students who were absent at least MIN_ABSENCES times in the last WINDOW_DAYS days, the most absent first.
 */
final class FrequentAbsenteesQuery
{
    public const int WINDOW_DAYS = 30;

    public const int MIN_ABSENCES = 3;

    /**
     * @return Collection<int, Student> Each has an absences_count.
     */
    public function __invoke(int $limit = 5): Collection
    {
        $from = today()->subDays(self::WINDOW_DAYS)->toDateString();
        $to = today()->toDateString();

        // The same condition counts the absences and keeps only students with enough of them. whereHas with a
        // count works on SQLite and MySQL; HAVING without GROUP BY fails on SQLite.
        $absences = fn ($attendances) => $attendances
            ->where('status', AttendanceStatus::ABSENT)
            ->whereHas('classSession', fn ($session) => $session->whereDate('date', '>=', $from)->whereDate('date', '<=', $to));

        return Student::query()
            ->select(['students.id', 'students.name'])
            ->where('students.status', StudentStatus::ACTIVE)
            ->withCount(['attendances as absences_count' => $absences])
            ->whereHas('attendances', $absences, '>=', self::MIN_ABSENCES)
            ->orderByDesc('absences_count')
            ->orderBy('students.name')
            ->limit($limit)
            ->get();
    }
}
