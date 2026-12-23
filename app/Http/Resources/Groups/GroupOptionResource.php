<?php

namespace App\Http\Resources\Groups;

use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Group
 */
class GroupOptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'value' => $this->id,
            'label' => $this->name,
            'fee_amount' => $this->fee_amount / 100,
            'fee_type_label' => $this->fee_type->label(),
        ];
    }
}
