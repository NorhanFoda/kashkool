<?php

namespace App\Queries\Organizations;

use App\Models\Organization;
use App\Models\User;

/**
 * The absence and lateness toggles of the user's organization.
 */
final class NotificationSettingsQuery
{
    /**
     * @return array{absence: bool, lateness: bool}
     */
    public function __invoke(User $user): array
    {
        return Organization::query()->whereKey($user->organization_id)->firstOrFail()->notificationSettings();
    }
}
