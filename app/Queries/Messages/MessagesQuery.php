<?php

namespace App\Queries\Messages;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Message;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The message log: every message of the center, newest first, narrowed by status, type, the day it was
 * prepared (from and to, both included) and a search on the guardian's name or phone and the student's name.
 */
final class MessagesQuery
{
    /**
     * @param  string|null  $from  A date (Y-m-d).
     * @param  string|null  $to  A date (Y-m-d).
     * @return LengthAwarePaginator<int, Message>
     */
    public function __invoke(
        ?MessageStatus $status = null,
        ?MessageType $type = null,
        string $search = '',
        ?string $from = null,
        ?string $to = null,
    ): LengthAwarePaginator {
        $like = '%'.addcslashes($search, '%_\\').'%';
        // Phones are stored as +20..., so a typed 010... is matched without its leading zero.
        $phoneDigits = ltrim((string) preg_replace('/\D/', '', $search), '0');

        return Message::query()
            ->with(['student:id,name', 'guardian:id,name,phone,relation', 'classSession:id,group_id,date', 'classSession.group:id,name'])
            ->when($status, fn ($query, MessageStatus $status) => $query->where('status', $status))
            ->when($type, fn ($query, MessageType $type) => $query->where('type', $type))
            ->when($from, fn ($query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn ($query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query
                    ->whereHas('guardian', fn ($guardian) => $guardian->where(
                        fn ($guardian) => $guardian
                            ->where('name', 'like', $like)
                            ->when($phoneDigits !== '', fn ($guardian) => $guardian->orWhere('phone', 'like', '%'.$phoneDigits.'%')),
                    ))
                    ->orWhereHas('student', fn ($student) => $student->where('name', 'like', $like)),
            ))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
