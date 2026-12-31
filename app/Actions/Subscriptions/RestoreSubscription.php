<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;

/**
 * Undoes a cancellation made by mistake: the period is a trial again (no billing day) or a paid month again.
 * Only a cancelled period that has not ended yet comes back, and only while the center has no other running period.
 */
class RestoreSubscription
{
    /**
     * Returns false when the period cannot be restored.
     */
    public function handle(Subscription $subscription): bool
    {
        $today = today()->toDateString();

        if ($subscription->status !== SubscriptionStatus::CANCELLED || $subscription->ends_at->toDateString() <= $today) {
            return false;
        }

        $hasRunningPeriod = Subscription::query()
            ->where('organization_id', $subscription->organization_id)
            ->whereKeyNot($subscription->id)
            ->whereIn('status', [SubscriptionStatus::TRIAL, SubscriptionStatus::ACTIVE])
            ->where('ends_at', '>', $today)
            ->exists();

        if ($hasRunningPeriod) {
            return false;
        }

        $subscription->update([
            'status' => $subscription->billing_day === null ? SubscriptionStatus::TRIAL : SubscriptionStatus::ACTIVE,
            'cancelled_at' => null,
        ]);

        return true;
    }
}
