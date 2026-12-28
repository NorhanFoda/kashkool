<?php

namespace App\Actions\Team;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Removes an assistant of the owner's center. Owners and people of other centers are never touched.
 */
class RemoveAssistant
{
    /**
     * @return bool False when the center has no such assistant.
     */
    public function handle(User $owner, int $userId): bool
    {
        // User is not tenant-scoped, so the center and the role are part of the condition.
        return User::query()
            ->where('organization_id', $owner->organization_id)
            ->where('role', UserRole::ASSISTANT)
            ->whereKey($userId)
            ->delete() > 0;
    }
}
