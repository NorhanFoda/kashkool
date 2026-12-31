<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;

/**
 * Starts the free trial of a new center on the plan it chose (the default plan when none was chosen). The
 * trial lasts the plan's trial days from today and costs nothing. Returns null when there is no plan to
 * start it on.
 */
class StartTrial
{
    public function handle(Organization $organization, ?int $planId = null): ?Subscription
    {
        $plan = $planId !== null
            ? Plan::query()->find($planId)
            : Plan::query()->where('is_default', true)->first();

        if ($plan === null) {
            return null;
        }

        return Subscription::create([
            'organization_id' => $organization->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::TRIAL,
            'price' => 0,
            'billing_day' => null,
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays($plan->trial_days)->toDateString(),
        ]);
    }
}
