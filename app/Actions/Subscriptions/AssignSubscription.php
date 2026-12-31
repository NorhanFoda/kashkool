<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Starts the first paid month of a center on a plan, recorded by hand by the super admin. A running trial
 * ends when the paid month starts. The price is copied from the plan.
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

        return DB::transaction(function () use ($organization, $plan, $startsAt, $today): Subscription {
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
                'price' => $plan->price,
                'billing_day' => $startsAt->day,
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $this->nextPeriodEnd->handle($startsAt, $startsAt->day)->toDateString(),
            ]);
        });
    }
}
