<?php

namespace App\Queries\Dashboard;

use App\Enums\StudentStatus;
use App\Models\Student;

/**
 * How many students are currently active in the center.
 */
final class ActiveStudentsCountQuery
{
    public function __invoke(): int
    {
        return Student::query()->where('status', StudentStatus::ACTIVE)->count();
    }
}
