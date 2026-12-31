<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Deletes every center that only used the free trial, once the retention months after its last trial have
 * passed (see Organization::deletionDateFor, the same date the lock screen shows). Never touched: a center that
 * ever had a paid month, a suspended center, a center covered today, a center with no period at all and a center
 * the super admin exempted (its date moves past the exemption).
 * One center failing is reported and does not stop the others. Safe to run more than once a day.
 */
class PurgeAbandonedTrials
{
    public function __construct(private readonly DeleteOrganization $deleteOrganization) {}

    /**
     * @param  bool  $dryRun  Only list the centers that would be deleted.
     * @return Collection<int, string> The names of the centers deleted (or that would be).
     */
    public function handle(bool $dryRun = false): Collection
    {
        $deleted = collect();

        // The query only narrows the candidates; the date rule below decides.
        Organization::query()
            ->abandonedTrial()
            ->lazyById()
            ->each(function (Organization $organization) use ($dryRun, $deleted): void {
                $date = Organization::deletionDateFor($organization->subscriptions()->get(), $organization->deletion_exempt_until);

                if ($date === null || $date->toDateString() > today()->toDateString()) {
                    return;
                }

                try {
                    if (! $dryRun) {
                        $this->deleteOrganization->handle($organization);
                    }

                    $deleted->push($organization->name);
                } catch (Throwable $e) {
                    report($e);
                }
            });

        return $deleted;
    }
}
