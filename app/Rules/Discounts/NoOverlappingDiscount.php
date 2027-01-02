<?php

namespace App\Rules\Discounts;

use App\Models\PlanDiscount;
use Closure;
use DateTimeImmutable;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The value is the first day of a discount, and the plan has no other active discount between it and the last day.
 */
class NoOverlappingDiscount implements ValidationRule
{
    public function __construct(
        private readonly int $planId,
        private readonly string $endsAt,
        private readonly ?int $exceptId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $lastDay = DateTimeImmutable::createFromFormat('!Y-m-d', $this->endsAt);

        // A missing or wrong last day is reported by its own rules.
        if ($lastDay === false || $lastDay->format('Y-m-d') !== $this->endsAt) {
            return;
        }

        if (PlanDiscount::query()->overlapping($this->planId, (string) $value, $this->endsAt, $this->exceptId)->exists()) {
            $fail('discounts.cannot_activate_overlap')->translate();
        }
    }
}
