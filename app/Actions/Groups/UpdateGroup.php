<?php

namespace App\Actions\Groups;

use App\Actions\Messages\PrepareChangeMessages;
use App\Enums\ChangeNews;
use App\Models\Group;
use App\Models\GroupSchedule;
use Illuminate\Support\Facades\DB;

/**
 * Updates a group and tells its guardians when its weekly times changed. The times of a stopped group concern nobody
 * yet, so the change is remembered and told when the group is back.
 */
class UpdateGroup
{
    public function __construct(
        private readonly SaveGroup $saveGroup,
        private readonly PrepareChangeMessages $prepareMessages,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated data.
     * @return int How many messages are ready to send.
     */
    public function handle(Group $group, array $data): int
    {
        return DB::transaction(function () use ($group, $data): int {
            $before = $this->slots($group);
            $this->saveGroup->handle($group, $data);

            if ($this->slots($group) === $before) {
                return 0;
            }

            if (! $group->isActive()) {
                $group->forceFill(['reschedule_pending' => true])->save();

                return 0;
            }

            return $this->prepareMessages->handle(ChangeNews::GROUP_RESCHEDULED, $group);
        });
    }

    /**
     * The weekly times in a fixed order, to compare them.
     *
     * @return array<int, string>
     */
    private function slots(Group $group): array
    {
        return $group->schedules()
            ->orderBy('weekday')
            ->orderBy('start_time')
            ->get()
            ->map(fn (GroupSchedule $slot): string => $slot->weekday.'|'.$slot->start_time.'|'.$slot->end_time)
            ->all();
    }
}
