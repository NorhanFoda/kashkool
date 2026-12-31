<?php

namespace App\Queries\Organizations;

use App\Models\Organization;
use Illuminate\Support\Collection;

/**
 * The trial-only centers that are about to be deleted: their deletion date is within the given days from today
 * (or already due), plus the centers the super admin has exempted, whatever their new date. Soonest first.
 * Each center carries `deletion_date` (exemption included), its owner and its periods with their plans.
 */
final class PendingDeletionsQuery
{
    /**
     * @return Collection<int, Organization>
     */
    public function __invoke(int $withinDays): Collection
    {
        $limit = today()->addDays($withinDays)->toDateString();
        $today = today()->toDateString();

        return Organization::query()
            ->abandonedTrial()
            ->with(['owner', 'subscriptions.plan:id,name'])
            ->get()
            ->each(fn (Organization $organization) => $organization->setAttribute('deletion_date', Organization::deletionDateFor($organization->subscriptions, $organization->deletion_exempt_until)))
            ->filter(fn (Organization $organization): bool => $organization->deletion_date !== null
                && ($organization->deletion_date->toDateString() <= $limit
                    || ($organization->deletion_exempt_until !== null && $organization->deletion_exempt_until->toDateString() >= $today)))
            ->sortBy(fn (Organization $organization): string => $organization->deletion_date?->toDateString().sprintf('%010d', $organization->id))
            ->values();
    }
}
