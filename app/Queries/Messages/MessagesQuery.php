<?php

namespace App\Queries\Messages;

use App\Models\Message;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The message log: every message of the center, newest first, narrowed by the filters the Message model declares.
 */
final class MessagesQuery
{
    /**
     * @param  array<string, mixed>  $filters  Filter name => value, see Message::$filters
     * @return LengthAwarePaginator<int, Message>
     */
    public function __invoke(array $filters = []): LengthAwarePaginator
    {
        return Message::query()
            ->with(['student:id,name', 'guardian:id,name,phone,relation', 'classSession:id,group_id,date', 'classSession.group:id,name'])
            ->filter($filters)
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
