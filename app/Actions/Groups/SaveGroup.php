<?php

namespace App\Actions\Groups;

use App\Enums\SessionStatus;
use App\Models\Group;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a group together with its weekly slots, then keeps its sessions in line.
 */
class SaveGroup
{
    public function __construct(private readonly GenerateSessions $generateSessions) {}

    /**
     * @param  array<string, mixed>  $data  Validated data.
     */
    public function handle(Group $group, array $data): Group
    {
        return DB::transaction(function () use ($group, $data): Group {
            $group->fill(Arr::except($data, 'schedules'))->save();

            $slots = $this->normalizeSlots($data['schedules']);

            $group->schedules()->delete();
            $group->schedules()->createMany($slots->all());

            $this->syncFutureSessions($group, $slots);
            $this->generateSessions->handle($group);

            return $group;
        });
    }

    /**
     * @param  list<array{weekday: int|string, start_time: string, end_time: string}>  $schedules
     * @return Collection<int, array{weekday: int, start_time: string, end_time: string}>
     */
    private function normalizeSlots(array $schedules): Collection
    {
        return collect($schedules)
            ->map(fn (array $slot): array => [
                'weekday' => (int) $slot['weekday'],
                'start_time' => Carbon::parse($slot['start_time'])->format('H:i:s'),
                'end_time' => Carbon::parse($slot['end_time'])->format('H:i:s'),
            ])
            ->unique(fn (array $slot): string => $slot['weekday'].'|'.$slot['start_time'])
            ->values();
    }

    /**
     * Brings the future generated sessions in line with the new slots:
     * - a session whose slot is gone is deleted, unless attendance was already recorded for it;
     * - a session whose slot only changed its end time gets the new end time.
     *
     * Past, held, cancelled and moved sessions are history and stay untouched.
     *
     * @param  Collection<int, array{weekday: int, start_time: string, end_time: string}>  $slots
     */
    private function syncFutureSessions(Group $group, Collection $slots): void
    {
        $endTimes = $slots->mapWithKeys(
            fn (array $slot): array => [$slot['weekday'].'|'.$slot['start_time'] => $slot['end_time']],
        );

        $future = $group->classSessions()
            ->where('status', SessionStatus::SCHEDULED)
            ->where('date', '>=', Carbon::today()->toDateString())
            ->withExists('attendances')
            ->get();

        $obsolete = [];
        $newEndTimes = [];

        foreach ($future as $session) {
            $key = $session->date->dayOfWeek.'|'.$session->start_time;

            if (! $endTimes->has($key)) {
                if (! $session->attendances_exists) {
                    $obsolete[] = $session->id;
                }

                continue;
            }

            if ($session->end_time !== $endTimes[$key]) {
                $newEndTimes[$endTimes[$key]][] = $session->id;
            }
        }

        if ($obsolete !== []) {
            $group->classSessions()->whereKey($obsolete)->delete();
        }

        foreach ($newEndTimes as $endTime => $ids) {
            $group->classSessions()->whereKey($ids)->update(['end_time' => $endTime]);
        }
    }
}
