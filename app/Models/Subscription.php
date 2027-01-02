<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Concerns\HasFilter;
use App\Concerns\StoresPlainDates;
use App\Enums\SubscriptionStatus;
use Carbon\CarbonImmutable;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One monthly period of a center's subscription (or its trial). It covers starts_at up to, not including, ends_at.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $plan_id
 * @property SubscriptionStatus $status Stored: trial, active or cancelled. See displayStatus().
 * @property int $price Piasters, copied from the plan or its discount when the period was created.
 * @property int|null $billing_day Day of the month the first paid period started on; empty for a trial.
 * @property int|null $discount_id The discount the period was priced with.
 * @property CarbonImmutable|null $discount_ends_at A renewal that starts before this day keeps the discount price.
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property Carbon|null $cancelled_at
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'plan_id', 'status', 'price', 'billing_day', 'discount_id', 'discount_ends_at', 'starts_at', 'ends_at', 'cancelled_at', 'notes'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use BelongsToOrganization, HasFactory, HasFilter, StoresPlainDates;

    /**
     * The filters of the subscriptions list; each name is a filter<Name> scope (search comes from HasFilter).
     *
     * @var list<string>
     */
    protected array $filters = ['status', 'search'];

    /**
     * The columns of the search filter: the center's name.
     *
     * @var list<string>
     */
    protected array $searchable = ['organization.name'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'price' => 'integer',
            'billing_day' => 'integer',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * The first day of the period, stored as a plain day (see StoresPlainDates).
     *
     * @return Attribute<CarbonImmutable, string|Carbon|CarbonImmutable>
     */
    protected function startsAt(): Attribute
    {
        return $this->dateOnly();
    }

    /**
     * The day the period ends: it is not covered any more on this day. Stored like starts_at.
     *
     * @return Attribute<CarbonImmutable, string|Carbon|CarbonImmutable>
     */
    protected function endsAt(): Attribute
    {
        return $this->dateOnly();
    }

    /**
     * Empty when the period has no discount. Stored like starts_at.
     *
     * @return Attribute<CarbonImmutable|null, string|Carbon|CarbonImmutable|null>
     */
    protected function discountEndsAt(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?CarbonImmutable => $value === null ? null : CarbonImmutable::parse($value)->startOfDay(),
            set: fn (string|Carbon|CarbonImmutable|null $value): ?string => $value === null ? null : CarbonImmutable::parse($value)->toDateString(),
        );
    }

    /**
     * The status to show: a cancelled period stays cancelled, a trial or paid period whose end date has passed is expired.
     */
    public function displayStatus(): SubscriptionStatus
    {
        if ($this->status === SubscriptionStatus::CANCELLED) {
            return SubscriptionStatus::CANCELLED;
        }

        return $this->ends_at->toDateString() <= today()->toDateString() ? SubscriptionStatus::EXPIRED : $this->status;
    }

    /**
     * Trial or active periods that cover the day (today when none is given).
     *
     * @param  Builder<Subscription>  $query
     */
    #[Scope]
    protected function covering(Builder $query, ?string $date = null): void
    {
        $date ??= today()->toDateString();

        $query
            ->whereIn('status', [SubscriptionStatus::TRIAL, SubscriptionStatus::ACTIVE])
            ->where('starts_at', '<=', $date)
            ->where('ends_at', '>', $date);
    }

    /**
     * Periods with this status as shown (see displayStatus); an unknown value leaves the list unfiltered.
     *
     * @param  Builder<Subscription>  $query
     */
    #[Scope]
    protected function filterStatus(Builder $query, SubscriptionStatus|string $status): void
    {
        $status = $status instanceof SubscriptionStatus ? $status : SubscriptionStatus::tryFrom($status);
        $today = today()->toDateString();

        if ($status === SubscriptionStatus::EXPIRED) {
            $query->whereIn('status', [SubscriptionStatus::TRIAL, SubscriptionStatus::ACTIVE])->where('ends_at', '<=', $today);
        } elseif ($status === SubscriptionStatus::CANCELLED) {
            $query->where('status', SubscriptionStatus::CANCELLED);
        } elseif ($status !== null) {
            $query->where('status', $status)->where('ends_at', '>', $today);
        }
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
