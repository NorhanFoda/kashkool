<?php

namespace App\Enums;

enum MessageStatus: string
{
    case PREPARED = 'prepared';
    case OPENED = 'opened';
    case SENT_MARKED = 'sent_marked';
    case FAILED = 'failed';
    case SKIPPED = 'skipped';

    public function label(): string
    {
        return __('enums.message_status.'.$this->value);
    }
}
