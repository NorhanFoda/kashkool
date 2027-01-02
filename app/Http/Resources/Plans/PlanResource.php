<?php

namespace App\Http\Resources\Plans;

use App\Http\Resources\Discounts\RunningDiscountResource;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Plan
 */
class PlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price / 100,
            'trial_days' => $this->trial_days,
            'student_limit' => $this->student_limit,
            'group_limit' => $this->group_limit,
            'is_active' => $this->is_active,
            'is_default' => $this->is_default,
            'sort_order' => $this->sort_order,
            'discount' => $this->whenLoaded('runningDiscount', fn (): array => RunningDiscountResource::make($this->runningDiscount)->resolve()),
        ];
    }
}
