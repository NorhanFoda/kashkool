<?php

namespace App\Enums;

enum ChargeKind: string
{
    case MONTHLY = 'monthly';
    case SESSION = 'session';

    public function label(): string
    {
        return __('enums.charge_kind.'.$this->value);
    }
}
