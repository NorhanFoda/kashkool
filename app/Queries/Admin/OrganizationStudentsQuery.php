<?php

namespace App\Queries\Admin;

use App\Models\Organization;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The students of one center, by name, with the number of guardians (read-only view of the super admin).
 */
final class OrganizationStudentsQuery
{
    /**
     * @return LengthAwarePaginator<int, Student>
     */
    public function __invoke(Organization $organization): LengthAwarePaginator
    {
        return $organization->students()
            ->withCount('guardians')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
    }
}
