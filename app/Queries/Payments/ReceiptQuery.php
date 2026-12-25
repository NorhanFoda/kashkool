<?php

namespace App\Queries\Payments;

use App\Models\Payment;

/**
 * A payment with everything its receipt shows: center, student, group, what was charged and what is left.
 */
final class ReceiptQuery
{
    public function __invoke(Payment $payment): Payment
    {
        return $payment->load([
            'organization:id,name',
            'receivedBy:id,name',
            'charge' => fn ($charge) => $charge
                ->withSum('payments as paid_amount', 'amount')
                ->withSum('payments as discount_amount', 'discount'),
            'charge.enrollment.student:id,name',
            'charge.enrollment.group:id,name',
        ]);
    }
}
