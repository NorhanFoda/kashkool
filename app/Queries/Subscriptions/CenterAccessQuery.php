<?php

namespace App\Queries\Subscriptions;

use App\Enums\CenterLockReason;
use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Where a center stands today: open or locked (and why), the trial it is on, and, for a center that only
 * used the trial, the day its data will be deleted. One read of the center's periods, so it is cheap enough
 * to run on every request.
 *
 * Every center must be subscribed (on a trial or a paid month): a center that is suspended, or that has no
 * trial or paid month covering today, is locked, including one that never had a period.
 */
final class CenterAccessQuery
{
    /**
     * @return array{
     *     locked: bool,
     *     reason: CenterLockReason|null,
     *     plan_name: string|null,
     *     trial: array{plan_name: string|null, starts_at: CarbonImmutable, ends_at: CarbonImmutable, days: int, days_left: int}|null,
     *     suspension: array{reason: string|null, contact: string|null}|null,
     *     deletion_date: CarbonImmutable|null,
     * }
     */
    public function __invoke(Organization $organization): array
    {
        $periods = $organization->subscriptions()->with('plan:id,name')->get();
        $today = today()->toDateString();

        $notCancelled = $periods->where('status', '!=', SubscriptionStatus::CANCELLED);
        $covering = $notCancelled
            ->filter(fn (Subscription $period): bool => $period->starts_at->toDateString() <= $today && $period->ends_at->toDateString() > $today)
            ->sortByDesc(fn (Subscription $period): string => $period->ends_at->toDateString())
            ->first();
        $latest = $covering ?? $notCancelled
            ->sortByDesc(fn (Subscription $period): string => $period->ends_at->toDateString().sprintf('%010d', $period->id))
            ->first();

        $suspended = $organization->isSuspended();
        $locked = $suspended || $covering === null;

        return [
            'locked' => $locked,
            'reason' => $locked ? $this->reason($suspended, $latest) : null,
            'plan_name' => $latest?->plan?->name,
            'trial' => $covering?->status === SubscriptionStatus::TRIAL && ! $suspended ? $this->trial($covering) : null,
            'suspension' => $suspended ? [
                'reason' => $organization->suspension_reason,
                'contact' => $organization->suspension_contact,
            ] : null,
            'deletion_date' => $suspended ? null : $this->deletionDate($periods),
        ];
    }

    private function reason(bool $suspended, ?Subscription $latest): CenterLockReason
    {
        return match (true) {
            $suspended => CenterLockReason::SUSPENDED,
            $latest === null => CenterLockReason::NO_SUBSCRIPTION,
            $latest->status === SubscriptionStatus::TRIAL => CenterLockReason::TRIAL_ENDED,
            default => CenterLockReason::SUBSCRIPTION_ENDED,
        };
    }

    /**
     * @return array{plan_name: string|null, starts_at: CarbonImmutable, ends_at: CarbonImmutable, days: int, days_left: int}
     */
    private function trial(Subscription $trial): array
    {
        return [
            'plan_name' => $trial->plan?->name,
            'starts_at' => $trial->starts_at,
            'ends_at' => $trial->ends_at,
            'days' => (int) $trial->starts_at->diffInDays($trial->ends_at),
            'days_left' => max(0, (int) CarbonImmutable::today()->diffInDays($trial->ends_at)),
        ];
    }

    /**
     * The day a trial-only center's data is deleted: the retention months after its last trial ended. Empty
     * when the center ever had a paid month (a paid period always has a billing day) or never had a trial.
     * A cancelled trial counts as ended on the day it was cancelled, if that came first.
     *
     * @param  Collection<int, Subscription>  $periods
     */
    private function deletionDate(Collection $periods): ?CarbonImmutable
    {
        if ($periods->whereNotNull('billing_day')->isNotEmpty()) {
            return null;
        }

        $lastEnd = $periods
            ->map(function (Subscription $trial): CarbonImmutable {
                $cancelledOn = $trial->cancelled_at !== null ? CarbonImmutable::parse($trial->cancelled_at->toDateString()) : null;

                return $cancelledOn !== null && $cancelledOn->lessThan($trial->ends_at) ? $cancelledOn : $trial->ends_at;
            })
            ->sortDesc()
            ->first();

        return $lastEnd?->addMonthsNoOverflow((int) config('kashkool.trial_retention_months'));
    }
}
