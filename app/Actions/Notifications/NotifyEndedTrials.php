<?php

namespace App\Actions\Notifications;

use App\Enums\AdminNotificationType;
use App\Enums\SubscriptionStatus;
use App\Models\Organization;

/**
 * Tells the super admin about every center whose trial ended without a paid subscription, once per center.
 * Safe to run more than once a day. Run from the console, where there is no logged-in user and so no tenant scope.
 *
 * Skipped: a center that is covered today (a running trial or paid month) and a center that ever had a paid period.
 */
class NotifyEndedTrials
{
    public function __construct(private readonly CreateAdminNotification $createNotification) {}

    /**
     * @return int How many notifications were created.
     */
    public function handle(): int
    {
        $created = 0;

        Organization::query()
            ->whereHas('subscriptions', fn ($periods) => $periods->where('status', SubscriptionStatus::TRIAL)->where('ends_at', '<=', today()->toDateString()))
            ->whereDoesntHave('subscriptions', fn ($periods) => $periods->covering())
            ->whereDoesntHave('subscriptions', fn ($periods) => $periods->where('status', SubscriptionStatus::ACTIVE))
            ->whereDoesntHave('adminNotifications', fn ($notifications) => $notifications->where('type', AdminNotificationType::TRIAL_ENDED))
            ->with('owner')
            ->lazyById()
            ->each(function (Organization $organization) use (&$created): void {
                $trial = $organization->subscriptions()
                    ->where('status', SubscriptionStatus::TRIAL)
                    ->with('plan:id,name')
                    ->orderByDesc('ends_at')
                    ->first();

                if ($trial === null) {
                    return;
                }

                $this->createNotification->handle($organization, AdminNotificationType::TRIAL_ENDED, [
                    'plan_name' => $trial->plan->name,
                    'ended_on' => $trial->ends_at->toDateString(),
                ]);

                $created++;
            });

        return $created;
    }
}
