<?php

namespace App\Enums;

enum SessionStatus: string
{
    case SCHEDULED = 'scheduled';
    case HELD = 'held';
    case CANCELLED = 'cancelled';
    case MOVED = 'moved';
}
