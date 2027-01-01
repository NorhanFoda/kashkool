<?php

namespace App\Actions\Groups;

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Group;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;

/**
 * Creates the class sessions of a group from its weekly slots.
 *
 * Only the group's term is covered (starts_on up to endsOn()), and never the past. When the term
 * ends the teacher renews it by editing the group. A stopped group gets no sessions.
 *
 * Safe to run repeatedly: the unique index on (group, date, start time) skips what already exists.
 */
class GenerateSessions
{
    /**
     * @return int Number of sessions created.
     */
    public function handle(Group $group): int
    {
        if (! $group->isActive()) {
            return 0;
        }

        $from = Carbon::today()->max($group->starts_on);
        $to = $group->endsOn();

        if ($from->gt($to)) {
            return 0;
        }

        $slots = $group->schedules()->get()->groupBy('weekday');

        if ($slots->isEmpty()) {
            return 0;
        }

        $now = now();
        $rows = [];

        foreach (CarbonPeriod::create($from->toDateString(), $to->toDateString()) as $day) {
            foreach ($slots->get($day->dayOfWeek, []) as $slot) {
                $rows[] = [
                    'organization_id' => $group->organization_id,
                    'group_id' => $group->id,
                    'date' => $day->toDateString(),
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'status' => SessionStatus::SCHEDULED->value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        $created = 0;

        foreach (array_chunk($rows, 500) as $chunk) {
            $created += ClassSession::query()->insertOrIgnore($chunk);
        }

        return $created;
    }
}
