<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;

/**
 * Cancels a period: it stops covering the center from now on. The row stays as history.
 */
class CancelSubscription
{
    /**
     * Returns false when the period was already cancelled.
     */
    public function handle(Subscription $subscription): bool
    {
        if ($subscription->status === SubscriptionStatus::CANCELLED) {
            return false;
        }

        $subscription->update(['status' => SubscriptionStatus::CANCELLED, 'cancelled_at' => now()]);

        return true;
    }
}
