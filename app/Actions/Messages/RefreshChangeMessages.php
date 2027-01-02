<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Message;
use App\Models\Organization;

/**
 * Brings the session and group change messages nobody opened in line with the settings: they follow the current
 * text, and the ones of a switched-off type are removed. Hand-edited, opened and sent messages are left alone.
 */
class RefreshChangeMessages
{
    public function __construct(private readonly BuildChangeBody $buildBody) {}

    public function handle(Organization $organization): void
    {
        foreach ([MessageType::SESSION_CHANGE, MessageType::GROUP_CHANGE] as $type) {
            $unopened = Message::query()
                ->where('organization_id', $organization->id)
                ->where('type', $type)
                ->whereIn('status', [MessageStatus::PREPARED, MessageStatus::SKIPPED]);

            if (! $organization->notificationEnabled($type)) {
                $unopened->delete();

                continue;
            }

            $messages = $unopened
                ->where('body_edited', false)
                ->with(['classSession.group', 'classSession.makeup', 'group', 'student', 'organization'])
                ->get();

            foreach ($messages as $message) {
                $body = $this->buildBody->forMessage($message);

                if ($body !== null && $body !== $message->body) {
                    $message->update(['body' => $body]);
                }
            }
        }
    }
}
