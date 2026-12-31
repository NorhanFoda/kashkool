<?php

namespace App\Actions\Notifications;

use App\Enums\AdminNotificationType;
use App\Models\AdminNotification;
use App\Models\Organization;
use App\Models\Subscription;

/**
 * Tells the super admin that a new center started a trial, on which plan and for how long.
 */
class NotifyTrialStarted
{
    public function __construct(private readonly CreateAdminNotification $createNotification) {}

    public function handle(Organization $organization, Subscription $trial): AdminNotification
    {
        return $this->createNotification->handle($organization, AdminNotificationType::TRIAL_STARTED, [
            'plan_name' => $trial->plan->name,
            'trial_days' => (int) $trial->starts_at->diffInDays($trial->ends_at),
            'ends_at' => $trial->ends_at->toDateString(),
        ]);
    }
}
