<?php

namespace App\Queries\Messages;

use App\Models\ClassSession;
use App\Models\Message;
use Illuminate\Database\Eloquent\Collection;

/**
 * The messages about a session (absence, lateness, or its cancellation or postponement), in the order they were prepared (students by name).
 */
final class SessionMessagesQuery
{
    /**
     * @return Collection<int, Message>
     */
    public function __invoke(ClassSession $session): Collection
    {
        return Message::query()
            ->where('class_session_id', $session->id)
            ->with(['student:id,name', 'guardian:id,name,phone,relation'])
            ->orderBy('id')
            ->get();
    }
}
