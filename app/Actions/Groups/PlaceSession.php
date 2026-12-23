<?php

namespace App\Actions\Groups;

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Group;

/**
 * Puts a session on a group's calendar at the given date and start time (H:i:s).
 *
 * A cancelled session of the same group at the same date and start time is brought back instead of
 * creating a second row, because a group cannot have two sessions that start at the same time.
 */
class PlaceSession
{
    /**
     * @param  array<string, mixed>  $attributes  end_time, status, source and, for a makeup, rescheduled_from_id.
     */
    public function handle(Group $group, string $date, string $start, array $attributes): ClassSession
    {
        $cancelled = $group->classSessions()
            ->whereDate('date', $date)
            ->where('start_time', $start)
            ->where('status', SessionStatus::CANCELLED)
            ->first();

        if ($cancelled !== null) {
            $cancelled->update($attributes);

            return $cancelled;
        }

        return $group->classSessions()->create(['date' => $date, 'start_time' => $start, ...$attributes]);
    }
}
