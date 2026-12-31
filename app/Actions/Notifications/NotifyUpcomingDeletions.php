<?php

namespace App\Actions\Notifications;

use App\Enums\AdminNotificationType;
use App\Models\Organization;
use App\Queries\Admin\DeletionWarningDaysQuery;
use App\Queries\Organizations\PendingDeletionsQuery;

/**
 * Tells the super admin about every trial-only center whose data will be deleted within the warning days, once per
 * center (an exemption removes the old warning, so a new one comes before the new date). Not sent on the deletion
 * day itself: the deletion runs at 02:00, before this job (09:00). Safe to run more than once a day.
 */
class NotifyUpcomingDeletions
{
    public function __construct(
        private readonly CreateAdminNotification $createNotification,
        private readonly PendingDeletionsQuery $pendingDeletions,
        private readonly DeletionWarningDaysQuery $warningDays,
    ) {}

    /**
     * @return int How many notifications were created.
     */
    public function handle(): int
    {
        $created = 0;
        $days = ($this->warningDays)();
        $limit = today()->addDays($days)->toDateString();

        foreach (($this->pendingDeletions)($days) as $organization) {
            $date = $organization->deletion_date;

            // The list also holds exempted centers whose new date is still far away: those are not warned yet.
            if ($date === null || $date->toDateString() <= today()->toDateString() || $date->toDateString() > $limit) {
                continue;
            }

            $notification = $this->createNotification->handle($organization, AdminNotificationType::DELETION_WARNING, [
                'plan_name' => $this->lastPlanName($organization),
                'deletion_date' => $date->toDateString(),
            ]);

            if ($notification->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }

    private function lastPlanName(Organization $organization): ?string
    {
        return $organization->subscriptions->sortByDesc(fn ($period): string => $period->ends_at->toDateString())->first()?->plan?->name;
    }
}
