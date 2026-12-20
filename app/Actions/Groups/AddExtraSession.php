<?php

namespace App\Actions\Groups;

use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Group;
use Illuminate\Support\Carbon;

/**
 * Adds a one-off session to a group, outside its weekly slots.
 *
 * A cancelled session of the same group at the same date and start time is brought back instead of
 * creating a second row, because a group cannot have two sessions that start at the same time.
 */
class AddExtraSession
{
    /**
     * @param  array<string, mixed>  $data  Validated data: date, start_time and end_time.
     */
    public function handle(Group $group, array $data): ClassSession
    {
        $date = (string) $data['date'];
        $start = Carbon::parse((string) $data['start_time'])->format('H:i:s');

        $attributes = [
            'end_time' => Carbon::parse((string) $data['end_time'])->format('H:i:s'),
            'status' => SessionStatus::SCHEDULED,
            'source' => SessionSource::EXTRA,
        ];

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
