<?php

namespace App\Queries\Notifications;

use App\Models\AdminNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The super admin's notifications, newest first. The filters are the ones the AdminNotification model declares.
 */
final class ListAdminNotificationsQuery
{
    /**
     * @param  array<string, mixed>  $filters  Filter name => value, see AdminNotification::$filters
     * @return LengthAwarePaginator<int, AdminNotification>
     */
    public function __invoke(array $filters = []): LengthAwarePaginator
    {
        return AdminNotification::query()
            ->filter($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
