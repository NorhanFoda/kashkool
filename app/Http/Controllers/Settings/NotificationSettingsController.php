<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Organizations\UpdateNotificationSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\NotificationSettingsRequest;
use App\Queries\Organizations\ChangeMessageSettingsQuery;
use App\Queries\Organizations\MessageTemplatesQuery;
use App\Queries\Organizations\NotificationSettingsQuery;
use App\Queries\Organizations\PaymentReminderSettingsQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class NotificationSettingsController extends Controller
{
    public function edit(NotificationSettingsRequest $request, NotificationSettingsQuery $notifications, MessageTemplatesQuery $templates, PaymentReminderSettingsQuery $reminders, ChangeMessageSettingsQuery $changes): Response
    {
        return Inertia::render('settings/Notifications', [
            'notifications' => $notifications($request->user()),
            'templates' => $templates($request->user()),
            'reminders' => $reminders($request->user()),
            'changes' => $changes($request->user()),
        ]);
    }

    public function update(NotificationSettingsRequest $request, UpdateNotificationSettings $updateSettings): RedirectResponse
    {
        $updateSettings->handle(
            $request->user(),
            $request->boolean('absence'),
            $request->boolean('lateness'),
            $request->validated('absence_template'),
            $request->validated('lateness_template'),
            $request->reminders(),
            $request->changes(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.settings_updated')]);

        return to_route('notifications.edit');
    }
}
