<?php

namespace App\Queries\Notifications;

use App\Models\AdminNotification;

/**
 * How many notifications the super admin has not read yet (the counter in the sidebar).
 */
final class UnreadNotificationsCountQuery
{
    public function __invoke(): int
    {
        return AdminNotification::query()->unread()->count();
    }
}
