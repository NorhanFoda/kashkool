<?php

namespace App\Http\Resources\Attendance;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A student on a session's attendance list. The attendances relation is loaded for that one session.
 *
 * @mixin Student
 */
class RosterStudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->attendances->first()?->status->value,
        ];
    }
}
