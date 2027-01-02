<?php

namespace App\Http\Resources\Discounts;

use App\Models\PlanDiscount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What is shown next to a plan while its discount runs.
 *
 * @mixin PlanDiscount
 */
class RunningDiscountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'price' => $this->price / 100,
            'ends_at' => $this->ends_at->toDateString(),
            'months' => $this->months,
        ];
    }
}
