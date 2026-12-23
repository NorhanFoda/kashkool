<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Models\Message;
use Illuminate\Support\Facades\DB;

/**
 * Lets the teacher rewrite the text of one message before (or while) it goes to one guardian.
 * A message already marked as sent, or skipped, is history and stays as it is.
 */
class UpdateMessageBody
{
    /**
     * @return bool False when the message can no longer be edited.
     */
    public function handle(Message $message, string $body): bool
    {
        $body = trim(str_replace(["\r\n", "\r"], "\n", $body));

        if ($body === '') {
            return false;
        }

        return DB::transaction(function () use ($message, $body): bool {
            $current = Message::query()->whereKey($message->getKey())->lockForUpdate()->first();

            if ($current === null || ! in_array($current->status, [MessageStatus::PREPARED, MessageStatus::OPENED], true)) {
                return false;
            }

            $current->update(['body' => $body, 'body_edited' => true]);

            return true;
        });
    }
}
