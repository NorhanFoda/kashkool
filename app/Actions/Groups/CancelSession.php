<?php

namespace App\Actions\Groups;

use App\Actions\Messages\PrepareChangeMessages;
use App\Enums\ChangeNews;
use App\Enums\SessionStatus;
use App\Models\ClassSession;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a planned session. Only a scheduled session with no attendance recorded can be cancelled;
 * a cancelled session frees its time slot, and a message is prepared for each guardian of the group.
 */
class CancelSession
{
    public function __construct(private readonly PrepareChangeMessages $prepareMessages) {}

    /**
     * Returns how many messages are ready to send, or null when the session is no longer cancellable. The check
     * and the update are one statement, so a concurrent attendance save cannot slip in between them.
     */
    public function handle(ClassSession $session): ?int
    {
        return DB::transaction(function () use ($session): ?int {
            $updated = ClassSession::query()
                ->whereKey($session->getKey())
                ->where('status', SessionStatus::SCHEDULED)
                ->whereDoesntHave('attendances')
                ->update(['status' => SessionStatus::CANCELLED]);

            return $updated === 1 ? $this->prepareMessages->handle(ChangeNews::SESSION_CANCELLED, $session->refresh()) : null;
        });
    }
}
