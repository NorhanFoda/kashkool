<?php

namespace App\Enums;

/**
 * Where a discount stands today. Never stored: it comes from the dates and the on/off switch.
 */
enum DiscountStatus: string
{
    case RUNNING = 'running';
    case UPCOMING = 'upcoming';
    case ENDED = 'ended';
    case STOPPED = 'stopped';

    public function label(): string
    {
        return __('enums.discount_status.'.$this->value);
    }
}
