<?php

namespace App\Http\Resources\Discounts;

use App\Models\PlanDiscount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PlanDiscount
 */
class DiscountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status();

        return [
            'id' => $this->id,
            'plan_name' => $this->plan->name,
            'plan_price' => $this->plan->price / 100,
            'price' => $this->price / 100,
            'starts_at' => $this->starts_at->toDateString(),
            'ends_at' => $this->ends_at->toDateString(),
            'months' => $this->months,
            'is_active' => $this->is_active,
            'status' => $status->value,
            'status_label' => $status->label(),
        ];
    }
}
