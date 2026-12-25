<?php

namespace App\Http\Resources\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A payment as its receipt shows it (see ReceiptQuery). Money goes out in pounds.
 *
 * @mixin Payment
 */
class ReceiptResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'receipt_no' => $this->receipt_no,
            'center_name' => $this->organization->name,
            'student_name' => $this->charge->enrollment->student->name,
            'group_name' => $this->charge->enrollment->group->name,
            'description' => $this->charge->description(),
            'amount' => $this->amount / 100,
            'discount' => $this->discount / 100,
            'method_label' => $this->method->label(),
            'paid_at' => $this->paid_at->format('Y-m-d H:i'),
            'received_by' => $this->received_by === null ? null : $this->receivedBy->name,
            'charge_amount' => $this->charge->amount / 100,
            'balance' => $this->charge->balance() / 100,
        ];
    }
}
