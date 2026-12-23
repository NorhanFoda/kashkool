<?php

namespace App\Queries\Messages;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Message;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Every message of the center in one list, newest first, optionally narrowed by status and type.
 */
final class MessagesQuery
{
    /**
     * @return LengthAwarePaginator<int, Message>
     */
    public function __invoke(?MessageStatus $status = null, ?MessageType $type = null): LengthAwarePaginator
    {
        return Message::query()
            ->with(['student:id,name', 'guardian:id,name,phone,relation', 'classSession:id,group_id,date', 'classSession.group:id,name'])
            ->when($status, fn ($query, MessageStatus $status) => $query->where('status', $status))
            ->when($type, fn ($query, MessageType $type) => $query->where('type', $type))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
