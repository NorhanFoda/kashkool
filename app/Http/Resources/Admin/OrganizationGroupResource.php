<?php

namespace App\Http\Resources\Admin;

use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Group
 */
class OrganizationGroupResource extends JsonResource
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
            'fee_type_label' => $this->fee_type->label(),
            'fee' => $this->fee_amount / 100,
            'students_count' => (int) $this->getAttribute('students_count'),
        ];
    }
}
