<?php

namespace App\Enums;

enum MessageType: string
{
    case ABSENCE = 'absence';
    case LATENESS = 'lateness';
    case PAYMENT_REMINDER = 'payment_reminder';
    case LESSON_CONTENT = 'lesson_content';
    case GRADE = 'grade';
    case SESSION_CHANGE = 'session_change';
    case GROUP_CHANGE = 'group_change';
    case MONTHLY_REPORT = 'monthly_report';

    public function label(): string
    {
        return __('enums.message_type.'.$this->value);
    }
}
