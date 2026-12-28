<?php

namespace App\Enums;

enum UserRole: string
{
    case OWNER = 'owner';
    case ASSISTANT = 'assistant';
    /** The platform owner. Has no organization; the admin area itself comes with US-F1. */
    case SUPER_ADMIN = 'super_admin';

    public function label(): string
    {
        return __('enums.user_role.'.$this->value);
    }
}
