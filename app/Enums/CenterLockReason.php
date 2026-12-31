<?php

namespace App\Enums;

/**
 * Why a center sees the lock screen instead of its screens.
 */
enum CenterLockReason: string
{
    /** The super admin stopped the account by hand. */
    case SUSPENDED = 'suspended';

    /** The free trial ended and no paid month covers today. */
    case TRIAL_ENDED = 'trial_ended';

    /** A paid month ended and was not renewed. */
    case SUBSCRIPTION_ENDED = 'subscription_ended';

    /** Every period of the center was cancelled, so nothing covers today. */
    case NO_SUBSCRIPTION = 'no_subscription';
}
