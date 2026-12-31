<?php

namespace App\Queries\Admin;

use App\Models\Group;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Collection;

/**
 * The groups of one center with the number of students enrolled now (read-only view of the super admin).
 */
final class OrganizationGroupsQuery
{
    /**
     * @return Collection<int, Group>
     */
    public function __invoke(Organization $organization): Collection
    {
        return $organization->groups()
            ->withCount(['enrollments as students_count' => fn ($enrollments) => $enrollments->whereNull('ended_at')])
            ->orderBy('name')
            ->get();
    }
}
