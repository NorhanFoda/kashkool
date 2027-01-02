<?php

namespace App\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Carbon;

/**
 * Whole-day columns stored as a plain Y-m-d string: the date cast would store a time too, and a string comparison
 * with a plain date would then be wrong on SQLite.
 */
trait StoresPlainDates
{
    /**
     * @return Attribute<CarbonImmutable, string|Carbon|CarbonImmutable>
     */
    protected function dateOnly(): Attribute
    {
        return Attribute::make(
            // Immutable on purpose: addDays() on a cached mutable date would change the stored value.
            get: fn (string $value): CarbonImmutable => CarbonImmutable::parse($value)->startOfDay(),
            set: fn (string|Carbon|CarbonImmutable $value): string => CarbonImmutable::parse($value)->toDateString(),
        );
    }
}
