<?php

namespace App\Http\Resources\Sessions;

use App\Models\ClassSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClassSession
 */
class DaySessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'group_name' => $this->group->name,
            'start_time' => substr($this->start_time, 0, 5),
            'end_time' => substr($this->end_time, 0, 5),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'source_label' => $this->source->label(),
            'present_count' => $this->getAttribute('present_count'),
            'absent_count' => $this->getAttribute('absent_count'),
            'late_count' => $this->getAttribute('late_count'),
            'can_mark' => $this->acceptsAttendance(),
        ];
    }
}
