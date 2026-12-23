<?php

namespace App\Http\Resources\Sessions;

use App\Enums\Weekday;
use App\Models\ClassSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClassSession
 */
class SessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'group_name' => $this->group->name,
            'date' => $this->date->toDateString(),
            'weekday_label' => Weekday::from($this->date->dayOfWeek)->label(),
            'start_time' => substr($this->start_time, 0, 5),
            'end_time' => substr($this->end_time, 0, 5),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'can_mark' => $this->acceptsAttendance(),
        ];
    }
}
