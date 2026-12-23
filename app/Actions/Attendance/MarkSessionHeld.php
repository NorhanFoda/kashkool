<?php

namespace App\Actions\Attendance;

use App\Enums\SessionStatus;
use App\Models\ClassSession;

/**
 * A planned session becomes held once its first attendance is recorded.
 */
class MarkSessionHeld
{
    public function handle(ClassSession $session): void
    {
        ClassSession::query()
            ->whereKey($session->getKey())
            ->where('status', SessionStatus::SCHEDULED)
            ->update(['status' => SessionStatus::HELD]);
    }
}
