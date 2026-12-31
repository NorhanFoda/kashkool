<?php

namespace App\Queries\Subscriptions;

use App\Models\Organization;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;

/**
 * The periods of one center, newest first.
 */
final class OrganizationSubscriptionsQuery
{
    /**
     * @return Collection<int, Subscription>
     */
    public function __invoke(Organization $organization): Collection
    {
        return $organization->subscriptions()
            ->with('plan:id,name')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->get();
    }
}
