<?php

namespace App\Enums;

enum MessageStatus: string
{
    case PREPARED = 'prepared';
    case OPENED = 'opened';
    case SENT_MARKED = 'sent_marked';
    case FAILED = 'failed';
    case SKIPPED = 'skipped';
}
