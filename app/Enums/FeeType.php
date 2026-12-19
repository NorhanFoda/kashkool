<?php

namespace App\Enums;

enum FeeType: string
{
    case MONTHLY = 'monthly';
    case PER_SESSION = 'per_session';
}
