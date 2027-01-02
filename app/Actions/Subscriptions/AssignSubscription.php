<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\PlanDiscount;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Starts the first paid month of a center on a plan, recorded by hand by the super admin. A running trial
 * ends when the paid month starts. The price is copied from the plan, or from the discount that runs on the plan
 * today when the center never had a paid month before.
 */
class AssignSubscription
{
    public function __construct(private readonly NextPeriodEnd $nextPeriodEnd) {}

    /**
     * Returns null when the center already has a paid month that has not ended (renew it instead).
     */
    public function handle(Organization $organization, int $planId, CarbonImmutable $startsAt): ?Subscription
    {
        $plan = Plan::query()->findOrFail($planId);
        $today = today()->toDateString();

        $hasRunningPaidMonth = $organization->subscriptions()
            ->where('status', SubscriptionStatus::ACTIVE)
            ->where('ends_at', '>', $today)
            ->exists();

        if ($hasRunningPaidMonth) {
            return null;
        }

        $discount = $this->discountFor($organization, $plan);

        return DB::transaction(function () use ($organization, $plan, $discount, $startsAt, $today): Subscription {
            // A trial that is still running ends when the paid month starts.
            $organization->subscriptions()
                ->where('status', SubscriptionStatus::TRIAL)
                ->where('ends_at', '>', $startsAt->toDateString())
                ->where('ends_at', '>', $today)
                ->get()
                ->each(fn (Subscription $trial) => $trial->update([
                    'ends_at' => $startsAt->max($trial->starts_at)->toDateString(),
                ]));

            return Subscription::create([
                'organization_id' => $organization->id,
                'plan_id' => $plan->id,
                'status' => SubscriptionStatus::ACTIVE,
                'price' => $discount->price ?? $plan->price,
                'billing_day' => $startsAt->day,
                'discount_id' => $discount?->id,
                'discount_ends_at' => $discount === null ? null : $this->discountEnd($discount, $startsAt)->toDateString(),
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $this->nextPeriodEnd->handle($startsAt, $startsAt->day)->toDateString(),
            ]);
        });
    }

    /**
     * Discounts are for new subscribers: a center with a paid month behind it pays the plan's price. A cancelled
     * month was a mistake, so it does not count.
     */
    private function discountFor(Organization $organization, Plan $plan): ?PlanDiscount
    {
        $hasPaidBefore = $organization->subscriptions()->where('status', SubscriptionStatus::ACTIVE)->exists();

        return $hasPaidBefore ? null : $plan->runningDiscount;
    }

    /**
     * The end of the last month at the discount price, counted like the periods themselves.
     */
    private function discountEnd(PlanDiscount $discount, CarbonImmutable $startsAt): CarbonImmutable
    {
        $end = $startsAt;

        for ($month = 0; $month < $discount->months; $month++) {
            $end = $this->nextPeriodEnd->handle($end, $startsAt->day);
        }

        return $end;
    }
}
