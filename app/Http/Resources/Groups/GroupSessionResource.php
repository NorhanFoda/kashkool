<?php

namespace App\Http\Resources\Groups;

use App\Enums\Weekday;
use App\Models\ClassSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClassSession
 */
class GroupSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->toDateString(),
            'weekday_label' => Weekday::from($this->date->dayOfWeek)->label(),
            'start_time' => substr($this->start_time, 0, 5),
            'end_time' => substr($this->end_time, 0, 5),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'source' => $this->source->value,
            'source_label' => $this->source->label(),
            'makeup_date' => $this->whenLoaded('makeup', fn (): ?string => $this->makeup?->date->toDateString()),
            'present_count' => $this->getAttribute('present_count'),
            'absent_count' => $this->getAttribute('absent_count'),
            'late_count' => $this->getAttribute('late_count'),
            'can_mark' => $this->acceptsAttendance(),
        ];
    }
}
