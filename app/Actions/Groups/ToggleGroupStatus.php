<?php

namespace App\Actions\Groups;

use App\Actions\Messages\PrepareChangeMessages;
use App\Actions\Subscriptions\EnsureWithinPlanLimit;
use App\Enums\ChangeNews;
use App\Enums\GroupStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\PlanLimit;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\Group;
use App\Models\Message;
use Illuminate\Support\Facades\DB;

/**
 * Switches a group between active and inactive. Students, past sessions, attendance and money stay.
 *
 * Stopping clears the coming sessions that have no attendance: the ones from the weekly slots are deleted
 * (turning the group on prepares them again), and the ones added by hand (extra or makeup) are cancelled.
 * Turning a group on again needs a free place in the plan's limit, because only active groups count.
 * The guardians of the group are told that it stopped, and the ones who were told are told when it is back.
 */
class ToggleGroupStatus
{
    public function __construct(
        private readonly EnsureWithinPlanLimit $ensureWithinLimit,
        private readonly GenerateSessions $generateSessions,
        private readonly PrepareChangeMessages $prepareMessages,
    ) {}

    /**
     * @return int How many messages are ready to send.
     */
    public function handle(Group $group): int
    {
        return DB::transaction(function () use ($group): int {
            $activating = $group->status !== GroupStatus::ACTIVE;

            if ($activating) {
                $this->ensureWithinLimit->handle(PlanLimit::GROUPS);
            }

            // New times nobody opened yet would be lost behind "the group stopped", so they are told when it is back.
            if (! $activating && $this->hasUntoldTimes($group)) {
                $group->forceFill(['reschedule_pending' => true]);
            }

            $group->status = $activating ? GroupStatus::ACTIVE : GroupStatus::INACTIVE;
            $group->save();

            if ($activating) {
                $this->generateSessions->handle($group);
            } else {
                $this->clearComingSessions($group);
            }

            if (! $activating) {
                return $this->prepareMessages->handle(ChangeNews::GROUP_STOPPED, $group);
            }

            $prepared = $this->prepareMessages->handle(ChangeNews::GROUP_RESUMED, $group, toEveryone: $group->reschedule_pending);
            $group->forceFill(['reschedule_pending' => false])->save();

            return $prepared;
        });
    }

    private function hasUntoldTimes(Group $group): bool
    {
        return Message::query()
            ->where('group_id', $group->id)
            ->whereIn('news', [ChangeNews::GROUP_RESCHEDULED, ChangeNews::GROUP_RESUMED])
            ->where('status', MessageStatus::PREPARED)
            ->exists();
    }

    private function clearComingSessions(Group $group): void
    {
        $coming = $group->classSessions()
            ->where('status', SessionStatus::SCHEDULED)
            ->where('date', '>=', today()->toDateString())
            ->whereDoesntHave('attendances');

        (clone $coming)->where('source', SessionSource::SCHEDULED)->delete();

        $byHand = (clone $coming)->where('source', '!=', SessionSource::SCHEDULED)->get();
        $group->classSessions()->whereKey($byHand->modelKeys())->update(['status' => SessionStatus::CANCELLED]);

        // "The session is back" and "it moved to this date" are no longer true, so nobody should still send them.
        Message::query()
            ->whereIn('class_session_id', [...$byHand->modelKeys(), ...$byHand->pluck('rescheduled_from_id')->filter()->all()])
            ->where('type', MessageType::SESSION_CHANGE)
            ->whereIn('status', [MessageStatus::PREPARED, MessageStatus::SKIPPED])
            ->delete();
    }
}
