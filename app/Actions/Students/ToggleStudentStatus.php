<?php

namespace App\Actions\Students;

use App\Enums\StudentStatus;
use App\Models\Student;

/**
 * Switches a student between active and inactive. Nothing is deleted; history stays.
 */
class ToggleStudentStatus
{
    public function handle(Student $student): Student
    {
        $student->status = $student->status === StudentStatus::ACTIVE ? StudentStatus::INACTIVE : StudentStatus::ACTIVE;
        $student->save();

        return $student;
    }
}
