<?php

namespace App\Actions\Students;

use App\Actions\Subscriptions\EnsureWithinPlanLimit;
use App\Enums\PlanLimit;
use App\Enums\StudentStatus;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Switches a student between active and inactive. Nothing is deleted; history stays.
 * Turning a student on again needs a free place in the plan's limit, because only active students count.
 */
class ToggleStudentStatus
{
    public function __construct(private readonly EnsureWithinPlanLimit $ensureWithinLimit) {}

    public function handle(Student $student): Student
    {
        return DB::transaction(function () use ($student): Student {
            $activating = $student->status !== StudentStatus::ACTIVE;

            if ($activating) {
                $this->ensureWithinLimit->handle(PlanLimit::STUDENTS);
            }

            $student->status = $activating ? StudentStatus::ACTIVE : StudentStatus::INACTIVE;
            $student->save();

            return $student;
        });
    }
}
