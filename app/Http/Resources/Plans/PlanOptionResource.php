<?php

namespace App\Http\Resources\Plans;

use App\Http\Resources\Discounts\RunningDiscountResource;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Plan
 */
class PlanOptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'value' => $this->id,
            'label' => $this->name,
            'is_default' => $this->is_default,
            'price' => $this->price / 100,
            'discount' => $this->whenLoaded('runningDiscount', fn (): array => RunningDiscountResource::make($this->runningDiscount)->resolve()),
        ];
    }
}
