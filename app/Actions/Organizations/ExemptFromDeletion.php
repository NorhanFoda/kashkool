<?php

namespace App\Actions\Organizations;

use App\Enums\AdminNotificationType;
use App\Models\AdminNotification;
use App\Models\Organization;
use Carbon\CarbonImmutable;

/**
 * The super admin keeps a trial-only center's data for some more days: the deletion date moves to the day after
 * the exemption ends. The earlier "about to be deleted" warning is removed so a new one is sent before the new
 * date. Does nothing for a center that is not going to be deleted (it paid once, or has no period).
 */
class ExemptFromDeletion
{
    /**
     * @return CarbonImmutable|null The last exempt day, or null when the center is not a trial-only center.
     */
    public function handle(Organization $organization, int $days): ?CarbonImmutable
    {
        if (Organization::deletionDateFor($organization->subscriptions()->get()) === null) {
            return null;
        }

        $until = CarbonImmutable::today()->addDays($days);

        $organization->forceFill(['deletion_exempt_until' => $until])->save();

        AdminNotification::query()
            ->where('organization_id', $organization->id)
            ->where('type', AdminNotificationType::DELETION_WARNING)
            ->delete();

        return $until;
    }
}
