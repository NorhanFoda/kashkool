<?php

namespace App\Http\Resources\Students;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Enrollment
 */
class EnrollmentResource extends JsonResource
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
            'group_fee' => $this->group->fee_amount / 100,
            'fee_type_label' => $this->group->fee_type->label(),
            'started_at' => $this->started_at->toDateString(),
            'custom_fee' => $this->custom_fee === null ? null : $this->custom_fee / 100,
        ];
    }
}
