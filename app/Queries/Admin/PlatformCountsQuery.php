<?php

namespace App\Queries\Admin;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;

/**
 * The numbers on the administration home: how many centers and owners the platform has.
 */
final class PlatformCountsQuery
{
    /**
     * @return array{organizations: int, owners: int}
     */
    public function __invoke(): array
    {
        return [
            'organizations' => Organization::query()->count(),
            'owners' => User::query()->where('role', UserRole::OWNER)->count(),
        ];
    }
}
