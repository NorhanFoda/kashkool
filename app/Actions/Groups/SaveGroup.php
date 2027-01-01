<?php

namespace App\Actions\Groups;

use App\Actions\Subscriptions\EnsureWithinPlanLimit;
use App\Enums\FeeType;
use App\Enums\PlanLimit;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\Group;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a group together with its weekly slots, then keeps its sessions in line.
 * A new group needs a free place in the plan's group limit.
 */
class SaveGroup
{
    public function __construct(
        private readonly GenerateSessions $generateSessions,
        private readonly EnsureWithinPlanLimit $ensureWithinLimit,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated data.
     */
    public function handle(Group $group, array $data): Group
    {
        return DB::transaction(function () use ($group, $data): Group {
            if (! $group->exists) {
                $this->ensureWithinLimit->handle(PlanLimit::GROUPS);
            }

            $group->fill($this->groupAttributes($data))->save();

            $slots = $this->normalizeSlots($data['schedules']);

            $group->schedules()->delete();
            $group->schedules()->createMany($slots->all());

            $this->syncFutureSessions($group, $slots);
            $this->generateSessions->handle($group);

            return $group;
        });
    }

    /**
     * The fee is entered in pounds and stored in piasters; only monthly fees have a due day.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function groupAttributes(array $data): array
    {
        $attributes = Arr::except($data, 'schedules');
        $attributes['fee_amount'] = (int) round((float) $data['fee_amount'] * 100);

        if ($data['fee_type'] === FeeType::PER_SESSION->value) {
            $attributes['due_day'] = null;
        }

        return $attributes;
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
     * - a session whose slot is gone, or that falls outside the term, is deleted, unless attendance
     *   was already recorded for it;
     * - a session whose slot only changed its end time gets the new end time.
     *
     * Past, held, cancelled and moved sessions are history and stay untouched, and so do the sessions
     * added by hand (extra or makeup): they never came from the weekly slots.
     *
     * @param  Collection<int, array{weekday: int, start_time: string, end_time: string}>  $slots
     */
    private function syncFutureSessions(Group $group, Collection $slots): void
    {
        $endTimes = $slots->mapWithKeys(
            fn (array $slot): array => [$slot['weekday'].'|'.$slot['start_time'] => $slot['end_time']],
        );

        $startsOn = $group->starts_on;
        $endsOn = $group->endsOn();

        $future = $group->classSessions()
            ->where('source', SessionSource::SCHEDULED)
            ->where('status', SessionStatus::SCHEDULED)
            ->where('date', '>=', Carbon::today()->toDateString())
            ->withExists('attendances')
            ->get();

        $obsolete = [];
        $newEndTimes = [];

        foreach ($future as $session) {
            $key = $session->date->dayOfWeek.'|'.$session->start_time;

            $outsideTerm = $session->date->lt($startsOn) || $session->date->gt($endsOn);

            if ($outsideTerm || ! $endTimes->has($key)) {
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
