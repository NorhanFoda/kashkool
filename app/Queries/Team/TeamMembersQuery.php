<?php

namespace App\Queries\Team;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * The people who can log in to one center: the owner first, then the assistants by name.
 */
final class TeamMembersQuery
{
    /**
     * @return Collection<int, User>
     */
    public function __invoke(User $user): Collection
    {
        // User is not tenant-scoped (authentication loads it before the center is known), so the center is explicit.
        return User::query()
            ->select(['id', 'name', 'email', 'phone', 'role'])
            ->where('organization_id', $user->organization_id)
            ->orderByRaw("case when role = 'owner' then 0 else 1 end")
            ->orderBy('name')
            ->get();
    }
}
