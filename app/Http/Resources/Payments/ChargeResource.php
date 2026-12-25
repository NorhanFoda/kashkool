<?php

namespace App\Http\Resources\Payments;

use App\Models\Charge;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Needs the paid_amount and discount_amount sums (see ChargesQuery). Money goes out in pounds.
 *
 * @mixin Charge
 */
class ChargeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $balance = $this->balance();
        $status = $balance === 0 ? 'paid' : ($this->settledAmount() > 0 ? 'partial' : 'unpaid');

        return [
            'id' => $this->id,
            'student_name' => $this->enrollment->student->name,
            'group_name' => $this->enrollment->group->name,
            'kind' => $this->kind->value,
            'kind_label' => $this->kind->label(),
            'description' => $this->description(),
            'due_date' => $this->due_date->toDateString(),
            'amount' => $this->amount / 100,
            'paid' => (int) $this->paid_amount / 100,
            'discount' => (int) $this->discount_amount / 100,
            'balance' => $balance / 100,
            'status' => $status,
            'status_label' => __('payments.status.'.$status),
        ];
    }
}
