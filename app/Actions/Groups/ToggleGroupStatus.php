<?php

namespace App\Actions\Groups;

use App\Actions\Subscriptions\EnsureWithinPlanLimit;
use App\Enums\GroupStatus;
use App\Enums\PlanLimit;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\Group;
use Illuminate\Support\Facades\DB;

/**
 * Switches a group between active and inactive. Students, past sessions, attendance and money stay.
 *
 * Stopping clears the coming sessions that have no attendance: the ones from the weekly slots are deleted
 * (turning the group on prepares them again), and the ones added by hand (extra or makeup) are cancelled.
 * Turning a group on again needs a free place in the plan's limit, because only active groups count.
 */
class ToggleGroupStatus
{
    public function __construct(
        private readonly EnsureWithinPlanLimit $ensureWithinLimit,
        private readonly GenerateSessions $generateSessions,
    ) {}

    public function handle(Group $group): Group
    {
        return DB::transaction(function () use ($group): Group {
            $activating = $group->status !== GroupStatus::ACTIVE;

            if ($activating) {
                $this->ensureWithinLimit->handle(PlanLimit::GROUPS);
            }

            $group->status = $activating ? GroupStatus::ACTIVE : GroupStatus::INACTIVE;
            $group->save();

            if ($activating) {
                $this->generateSessions->handle($group);
            } else {
                $this->clearComingSessions($group);
            }

            return $group;
        });
    }

    private function clearComingSessions(Group $group): void
    {
        $coming = $group->classSessions()
            ->where('status', SessionStatus::SCHEDULED)
            ->where('date', '>=', today()->toDateString())
            ->whereDoesntHave('attendances');

        (clone $coming)->where('source', SessionSource::SCHEDULED)->delete();
        (clone $coming)->where('source', '!=', SessionSource::SCHEDULED)->update(['status' => SessionStatus::CANCELLED]);
    }
}
