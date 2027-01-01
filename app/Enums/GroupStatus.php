<?php

namespace App\Enums;

enum GroupStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';

    public function label(): string
    {
        return __('enums.group_status.'.$this->value);
    }
}
