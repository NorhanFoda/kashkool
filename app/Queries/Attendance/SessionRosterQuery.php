<?php

namespace App\Queries\Attendance;

use App\Models\ClassSession;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;

/**
 * The attendance list of a session: the students on its roster with their record for this session.
 */
final class SessionRosterQuery
{
    /**
     * @return Collection<int, Student>
     */
    public function __invoke(ClassSession $session): Collection
    {
        return Student::query()
            ->onRosterOf($session)
            ->with(['attendances' => fn ($attendances) => $attendances->where('class_session_id', $session->id)])
            ->orderBy('name')
            ->get();
    }
}
