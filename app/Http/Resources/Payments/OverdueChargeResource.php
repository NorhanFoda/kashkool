<?php

namespace App\Http\Resources\Payments;

use App\Models\Charge;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A charge of the overdue list: the usual fields plus how many days late it is.
 *
 * @mixin Charge
 */
class OverdueChargeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...(new ChargeResource($this->resource))->toArray($request),
            'days_late' => (int) $this->due_date->diffInDays(today(), true),
        ];
    }
}
