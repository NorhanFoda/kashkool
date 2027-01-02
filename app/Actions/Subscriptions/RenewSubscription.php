<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Carbon\CarbonImmutable;

/**
 * Adds the next monthly period after the latest paid one, like a phone plan: a month that was paid for runs to its
 * end and the next one starts right after it, keeping the billing day. When the center renews late, the days
 * without a paid month are simply not covered and the new month starts today, with today's day as the billing
 * day. The price is the plan's current price; a center still inside its discount months keeps the discount price.
 */
class RenewSubscription
{
    public function __construct(private readonly NextPeriodEnd $nextPeriodEnd) {}

    /**
     * Returns null when the period is a trial, is cancelled, or is not the latest one of its center.
     */
    public function handle(Subscription $subscription): ?Subscription
    {
        if ($subscription->status !== SubscriptionStatus::ACTIVE) {
            return null;
        }

        $hasLaterPeriod = Subscription::query()
            ->where('organization_id', $subscription->organization_id)
            ->where('status', '!=', SubscriptionStatus::CANCELLED)
            ->where('ends_at', '>', $subscription->ends_at->toDateString())
            ->exists();

        if ($hasLaterPeriod) {
            return null;
        }

        $previousEnd = CarbonImmutable::parse($subscription->ends_at->toDateString());
        $startsAt = $previousEnd->max(CarbonImmutable::parse(today()->toDateString()));
        $billingDay = $startsAt->equalTo($previousEnd)
            ? ($subscription->billing_day ?? $subscription->starts_at->day)
            : $startsAt->day;

        $keepsDiscount = $subscription->discount_ends_at !== null
            && $startsAt->toDateString() < $subscription->discount_ends_at->toDateString();
        $planPrice = $subscription->plan->price;

        return Subscription::create([
            'organization_id' => $subscription->organization_id,
            'plan_id' => $subscription->plan_id,
            'status' => SubscriptionStatus::ACTIVE,
            // Never more than the plan itself, in case the plan became cheaper than the old discount.
            'price' => $keepsDiscount ? min($subscription->price, $planPrice) : $planPrice,
            'billing_day' => $billingDay,
            'discount_id' => $keepsDiscount ? $subscription->discount_id : null,
            'discount_ends_at' => $keepsDiscount ? $subscription->discount_ends_at : null,
            'starts_at' => $startsAt->toDateString(),
            'ends_at' => $this->nextPeriodEnd->handle($startsAt, $billingDay)->toDateString(),
        ]);
    }
}
