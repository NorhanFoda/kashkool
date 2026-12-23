<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Models\Message;
use Illuminate\Support\Facades\DB;

/**
 * Puts a hand-edited message back to the text the center's template gives today.
 */
class ResetMessageBody
{
    public function __construct(private readonly BuildAttendanceMessageBody $buildBody) {}

    /**
     * @return bool False when the message can no longer be reset (sent, skipped or not about a session).
     */
    public function handle(Message $message): bool
    {
        return DB::transaction(function () use ($message): bool {
            $current = Message::query()
                ->whereKey($message->getKey())
                ->with(['student', 'classSession.group', 'organization'])
                ->lockForUpdate()
                ->first();

            if ($current === null
                || ! in_array($current->status, [MessageStatus::PREPARED, MessageStatus::OPENED], true)
                || $current->student_id === null
                || $current->class_session_id === null) {
                return false;
            }

            $current->update([
                'body' => $this->buildBody->handle($current->type, $current->classSession, $current->student, $current->organization),
                'body_edited' => false,
            ]);

            return true;
        });
    }
}
