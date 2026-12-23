<?php

namespace App\Actions\Groups;

use App\Models\Group;

/**
 * Deletes a group together with its slots and sessions. A group that still has students cannot be deleted.
 */
class DeleteGroup
{
    /**
     * Returns false when the group still has students and was left untouched.
     */
    public function handle(Group $group): bool
    {
        if ($group->enrollments()->exists()) {
            return false;
        }

        $group->delete();

        return true;
    }
}
