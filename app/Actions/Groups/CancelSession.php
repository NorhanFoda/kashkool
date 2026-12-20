<?php

namespace App\Actions\Groups;

use App\Enums\SessionStatus;
use App\Models\ClassSession;

/**
 * Cancels a planned session. Only a scheduled session with no attendance recorded can be cancelled;
 * a cancelled session frees its time slot.
 */
class CancelSession
{
    /**
     * Returns false when the session is no longer cancellable. The check and the update are one
     * statement, so a concurrent attendance save cannot slip in between them.
     */
    public function handle(ClassSession $session): bool
    {
        $updated = ClassSession::query()
            ->whereKey($session->getKey())
            ->where('status', SessionStatus::SCHEDULED)
            ->whereDoesntHave('attendances')
            ->update(['status' => SessionStatus::CANCELLED]);

        return $updated === 1;
    }
}
