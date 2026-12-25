<?php

namespace App\Enums;

/**
 * Which charges the payments screen lists.
 */
enum ChargeFilter: string
{
    case OPEN = 'open';
    case SETTLED = 'settled';
    case ALL = 'all';
}
