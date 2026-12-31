<?php

namespace App\Enums;

enum AdminNotificationType: string
{
    case TRIAL_STARTED = 'trial_started';
    case TRIAL_ENDED = 'trial_ended';
    case DELETION_WARNING = 'deletion_warning';
    case CENTER_DELETED = 'center_deleted';

    public function label(): string
    {
        return __('enums.admin_notification_type.'.$this->value);
    }
}
