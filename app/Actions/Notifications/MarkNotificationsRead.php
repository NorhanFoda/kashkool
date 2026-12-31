<?php

namespace App\Actions\Notifications;

use App\Models\AdminNotification;

/**
 * Marks one notification as read, or every unread one when none is given. The first read date is kept.
 */
class MarkNotificationsRead
{
    /**
     * @return int How many notifications changed.
     */
    public function handle(?AdminNotification $notification = null): int
    {
        $unread = AdminNotification::query()->unread();

        if ($notification !== null) {
            $unread->whereKey($notification->id);
        }

        return $unread->update(['read_at' => now()]);
    }
}
