<?php

namespace App\Models;

use App\Concerns\StoresPlainDates;
use App\Enums\DiscountStatus;
use Carbon\CarbonImmutable;
use Database\Factories\PlanDiscountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A lower price on a plan for the centers that subscribe between two days. Global: it has no organization.
 *
 * @property int $id
 * @property int $plan_id
 * @property int $price Piasters per month.
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at The last day of the discount.
 * @property int $months Monthly periods the price stays for a subscriber.
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['plan_id', 'price', 'starts_at', 'ends_at', 'months', 'is_active'])]
class PlanDiscount extends Model
{
    /** @use HasFactory<PlanDiscountFactory> */
    use HasFactory, StoresPlainDates;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'months' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return Attribute<CarbonImmutable, string|Carbon|CarbonImmutable>
     */
    protected function startsAt(): Attribute
    {
        return $this->dateOnly();
    }

    /**
     * @return Attribute<CarbonImmutable, string|Carbon|CarbonImmutable>
     */
    protected function endsAt(): Attribute
    {
        return $this->dateOnly();
    }

    public function status(): DiscountStatus
    {
        $today = today()->toDateString();

        return match (true) {
            $this->ends_at->toDateString() < $today => DiscountStatus::ENDED,
            ! $this->is_active => DiscountStatus::STOPPED,
            $this->starts_at->toDateString() > $today => DiscountStatus::UPCOMING,
            default => DiscountStatus::RUNNING,
        };
    }

    /**
     * Discounts of the plan that are switched on and share a day with these dates (Y-m-d). A plan has one discount at a time.
     *
     * @param  Builder<PlanDiscount>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, int $planId, string $startsAt, string $endsAt, ?int $exceptId = null): void
    {
        $query
            ->where('plan_id', $planId)
            ->where('is_active', true)
            ->where('starts_at', '<=', $endsAt)
            ->where('ends_at', '>=', $startsAt)
            ->whereKeyNot($exceptId ?? 0);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
