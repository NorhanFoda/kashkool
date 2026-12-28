<?php

namespace App\Queries\Exams;

use App\Enums\AttendanceStatus;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;

/**
 * The students who can get a grade in an exam, by name, each with the grade they have (if any) and whether
 * they were marked absent from a session of the group on the day of the exam.
 */
final class ExamRosterQuery
{
    /**
     * @return Collection<int, Student>
     */
    public function __invoke(Exam $exam): Collection
    {
        return Student::query()
            ->onRosterOfExam($exam)
            ->select(['students.id', 'students.name'])
            ->addSelect(['score' => Grade::query()
                ->select('score')
                ->whereColumn('grades.student_id', 'students.id')
                ->where('grades.exam_id', $exam->id)
                ->limit(1),
            ])
            ->withExists(['attendances as was_absent' => fn ($attendances) => $attendances
                ->where('status', AttendanceStatus::ABSENT)
                ->whereHas('classSession', fn ($sessions) => $sessions
                    ->where('group_id', $exam->group_id)
                    ->whereDate('date', $exam->date->toDateString())),
            ])
            ->orderBy('students.name')
            ->get();
    }
}
