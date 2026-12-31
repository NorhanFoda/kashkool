<?php

namespace App\Queries\Admin;

use App\Enums\UserRole;
use App\Models\Organization;

/**
 * One center for the read-only view of the super admin: its counts and the people who sign in to it.
 */
final class OrganizationOverviewQuery
{
    public function __invoke(Organization $organization): Organization
    {
        return $organization
            ->loadCount([
                'groups',
                'students',
                'users as assistants_count' => fn ($users) => $users->where('role', UserRole::ASSISTANT),
            ])
            ->load('users:id,organization_id,name,email,phone,role');
    }
}
