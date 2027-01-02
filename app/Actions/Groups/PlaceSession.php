<?php

namespace App\Actions\Groups;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Group;
use Illuminate\Validation\ValidationException;

/**
 * Puts a session on a group's calendar at the given date and start time (H:i:s).
 *
 * A cancelled session of the same group at the same date and start time is brought back instead of
 * creating a second row, because a group cannot have two sessions that start at the same time.
 * A stopped group takes no new sessions until it is turned on again.
 */
class PlaceSession
{
    /**
     * @param  array<string, mixed>  $attributes  end_time, status, source and, for a makeup, rescheduled_from_id.
     *
     * @throws ValidationException When the group is stopped.
     */
    public function handle(Group $group, string $date, string $start, array $attributes): ClassSession
    {
        if (! $group->isActive()) {
            throw ValidationException::withMessages(['date' => __('groups.inactive')]);
        }

        $cancelled = $group->classSessions()
            ->whereDate('date', $date)
            ->where('start_time', $start)
            ->where('status', SessionStatus::CANCELLED)
            ->first();

        if ($cancelled !== null) {
            $cancelled->update($attributes);

            // "The session is cancelled" is no longer true, so a message nobody opened yet must not go out.
            $cancelled->messages()
                ->where('type', MessageType::SESSION_CHANGE)
                ->whereIn('status', [MessageStatus::PREPARED, MessageStatus::SKIPPED])
                ->delete();

            return $cancelled;
        }

        return $group->classSessions()->create(['date' => $date, 'start_time' => $start, ...$attributes]);
    }
}
