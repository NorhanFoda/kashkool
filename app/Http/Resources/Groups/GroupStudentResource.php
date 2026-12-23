<?php

namespace App\Http\Resources\Groups;

use App\Models\Student;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A student as listed inside a group: loaded through the enrollments pivot.
 *
 * @mixin Student
 */
class GroupStudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Pivot $enrollment */
        $enrollment = $this->getRelation('pivot');
        $customFee = $enrollment->getAttribute('custom_fee');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'started_at' => substr((string) $enrollment->getAttribute('started_at'), 0, 10),
            'custom_fee' => $customFee === null ? null : (int) $customFee / 100,
        ];
    }
}
