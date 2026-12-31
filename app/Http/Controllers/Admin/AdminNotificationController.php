<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Notifications\MarkNotificationsRead;
use App\Enums\AdminNotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Notifications\ListAdminNotificationsRequest;
use App\Http\Resources\Notifications\AdminNotificationResource;
use App\Models\AdminNotification;
use App\Queries\Notifications\ListAdminNotificationsQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The super admin's notifications: the list, opening one (which leads to its center) and marking them as read.
 */
class AdminNotificationController extends Controller
{
    public function index(ListAdminNotificationsRequest $request, ListAdminNotificationsQuery $listNotifications): Response
    {
        return Inertia::render('admin/notifications/Index', [
            'notifications' => AdminNotificationResource::collection($listNotifications(['status' => $request->status()]))->response()->getData(true),
            'filters' => ['status' => $request->status()],
        ]);
    }

    /**
     * Opening a notification marks it as read and leads to its center (back to the list when the center was deleted).
     */
    public function show(AdminNotification $notification, MarkNotificationsRead $markRead): RedirectResponse
    {
        $markRead->handle($notification);

        return match (true) {
            $notification->type === AdminNotificationType::DELETION_WARNING => to_route('admin.deletions.index'),
            $notification->organization_id === null => to_route('admin.notifications.index'),
            default => to_route('admin.organizations.show', $notification->organization_id),
        };
    }

    public function markRead(AdminNotification $notification, MarkNotificationsRead $markRead): RedirectResponse
    {
        $markRead->handle($notification);

        return back();
    }

    public function markAllRead(MarkNotificationsRead $markRead): RedirectResponse
    {
        $markRead->handle();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('admin_notifications.all_read')]);

        return back();
    }
}
