<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\Subscription;

/**
 * Sets the trial length of one center: the end date becomes the start date plus the days. Only a trial that is
 * still running changes; a date already in the past ends it at once, and a center whose trial already ended
 * stays as it is (it needs a subscription).
 */
class UpdateTrialLength
{
    /**
     * Returns false when the center has no running trial.
     */
    public function handle(Organization $organization, int $days): bool
    {
        /** @var Subscription|null $trial */
        $trial = $organization->subscriptions()
            ->where('status', SubscriptionStatus::TRIAL)
            ->where('ends_at', '>', today()->toDateString())
            ->latest('id')
            ->first();

        if ($trial === null) {
            return false;
        }

        $trial->update(['ends_at' => $trial->starts_at->addDays($days)->toDateString()]);

        return true;
    }
}
