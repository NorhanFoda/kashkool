<?php

namespace App\Http\Resources\Groups;

use App\Enums\Weekday;
use App\Models\Group;
use App\Models\GroupSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Group
 */
class GroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'subject' => $this->subject,
            'level' => $this->level,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'fee_type' => $this->fee_type->value,
            'fee_type_label' => $this->fee_type->label(),
            'fee_amount' => $this->fee_amount / 100,
            'due_day' => $this->due_day,
            'starts_on' => $this->starts_on->toDateString(),
            'term_months' => $this->term_months,
            'ends_on' => $this->endsOn()->toDateString(),
            'students_count' => $this->whenCounted('enrollments'),
            'next_session_date' => $this->when(isset($this->next_session_date), fn () => $this->next_session_date),
            'schedules' => $this->schedules
                ->sortBy(fn (GroupSchedule $slot): string => ($slot->weekday + 1) % 7 .'|'.$slot->start_time)
                ->map(fn (GroupSchedule $slot): array => [
                    'weekday' => $slot->weekday,
                    'weekday_label' => Weekday::from($slot->weekday)->label(),
                    'start_time' => substr($slot->start_time, 0, 5),
                    'end_time' => substr($slot->end_time, 0, 5),
                ])
                ->values()
                ->all(),
        ];
    }
}
