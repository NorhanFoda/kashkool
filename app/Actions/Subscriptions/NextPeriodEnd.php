<?php

namespace App\Actions\Subscriptions;

use Carbon\CarbonImmutable;

/**
 * The end of a monthly period: the same day of the next month. A period that started on the 29th, 30th or 31st
 * ends on the last day of a shorter month, and the next one goes back to the billing day.
 */
class NextPeriodEnd
{
    public function handle(CarbonImmutable $start, int $billingDay): CarbonImmutable
    {
        $next = $start->addMonthNoOverflow();

        return $next->day(min($billingDay, $next->daysInMonth));
    }
}
