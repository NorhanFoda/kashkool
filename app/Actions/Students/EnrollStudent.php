<?php

namespace App\Actions\Students;

use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Student;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Enrolls a student in a group from today. A student cannot be in the same group twice at once; one who
 * left earlier can join again, and joining again on the day they left simply reopens that enrollment.
 */
class EnrollStudent
{
    /**
     * Returns null when the student is already enrolled in the group.
     */
    public function handle(Student $student, int $groupId, int|float|string|null $customFee = null): ?Enrollment
    {
        return DB::transaction(function () use ($student, $groupId, $customFee): ?Enrollment {
            $group = Group::query()->findOrFail($groupId);
            $today = Date::today()->toDateString();
            $fee = Enrollment::feeToPiasters($customFee);

            $enrollments = Enrollment::query()->where('student_id', $student->id)->where('group_id', $group->id);

            if ((clone $enrollments)->whereNull('ended_at')->exists()) {
                return null;
            }

            $leftToday = (clone $enrollments)->whereDate('started_at', $today)->first();

            if ($leftToday !== null) {
                $leftToday->update(['ended_at' => null, 'custom_fee' => $fee]);

                return $leftToday;
            }

            return Enrollment::create([
                'student_id' => $student->id,
                'group_id' => $group->id,
                'started_at' => $today,
                'custom_fee' => $fee,
            ]);
        });
    }
}
