<?php

namespace App\Queries\Groups;

use App\Models\Group;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;

/**
 * The students currently enrolled in a group, by name, with the start date and special price of their enrollment.
 */
final class GroupStudentsQuery
{
    /**
     * @return Collection<int, Student>
     */
    public function __invoke(Group $group): Collection
    {
        return $group->students()
            ->wherePivotNull('ended_at')
            ->withPivot(['started_at', 'custom_fee'])
            ->orderBy('students.name')
            ->get();
    }
}
