<?php

namespace App\Enums;

enum SessionSource: string
{
    /** Generated from the group's weekly slots. */
    case SCHEDULED = 'scheduled';
    /** Added by hand outside the weekly slots. */
    case EXTRA = 'extra';
    /** Replaces a postponed session. */
    case MAKEUP = 'makeup';

    public function label(): string
    {
        return __('enums.session_source.'.$this->value);
    }
}
