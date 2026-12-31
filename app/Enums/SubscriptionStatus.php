<?php

namespace App\Enums;

/**
 * Trial, active and cancelled are stored. Expired is never stored: a trial or paid period whose end date has
 * passed is shown as expired (so no scheduled job is needed).
 */
enum SubscriptionStatus: string
{
    case TRIAL = 'trial';
    case ACTIVE = 'active';
    case EXPIRED = 'expired';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return __('enums.subscription_status.'.$this->value);
    }
}
