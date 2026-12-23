<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Models\Message;
use Illuminate\Support\Facades\DB;

/**
 * Records what the teacher did with a prepared message: opened WhatsApp, or confirmed it was sent.
 * A message only moves forward, and a guardian who opted out in the meantime is skipped instead.
 */
class UpdateMessageStatus
{
    /**
     * @return MessageStatus|null The status the message ends up with (skipped when the guardian opted out),
     *                            or null when the change is not allowed.
     */
    public function handle(Message $message, MessageStatus $status): ?MessageStatus
    {
        if (! in_array($status, [MessageStatus::OPENED, MessageStatus::SENT_MARKED], true)) {
            return null;
        }

        return DB::transaction(function () use ($message, $status): ?MessageStatus {
            $current = Message::query()->whereKey($message->getKey())->with('guardian')->lockForUpdate()->first();

            if ($current === null) {
                return null;
            }

            if ($current->status === $status) {
                return $status;
            }

            $allowedFrom = $status === MessageStatus::OPENED
                ? [MessageStatus::PREPARED]
                : [MessageStatus::PREPARED, MessageStatus::OPENED];

            if (! in_array($current->status, $allowedFrom, true)) {
                return null;
            }

            if ($current->guardian->hasOptedOut()) {
                $current->update(['status' => MessageStatus::SKIPPED]);

                return MessageStatus::SKIPPED;
            }

            $current->update([
                'status' => $status,
                'sent_at' => $status === MessageStatus::SENT_MARKED ? now() : $current->sent_at,
            ]);

            return $status;
        });
    }
}
