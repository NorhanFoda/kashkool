<?php

namespace App\Http\Controllers;

use App\Actions\Payments\RecordPayment;
use App\Http\Requests\Payments\StorePaymentRequest;
use App\Http\Resources\Payments\ReceiptResource;
use App\Models\Charge;
use App\Models\Payment;
use App\Queries\Payments\ReceiptQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    /**
     * On success the cashier lands on the receipt; a refusal stays on the list with a message.
     */
    public function store(StorePaymentRequest $request, Charge $charge, RecordPayment $recordPayment): RedirectResponse
    {
        $payment = $recordPayment->handle(
            $charge,
            $request->amountInPiasters(),
            $request->discountInPiasters(),
            $request->paymentMethod(),
            $request->paidAt(),
            $request->user(),
        );

        if ($payment === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('payments.not_recorded')]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('payments.recorded')]);

        return to_route('payments.show', $payment);
    }

    public function show(Payment $payment, ReceiptQuery $receipt): Response
    {
        return Inertia::render('payments/Show', [
            'payment' => (new ReceiptResource($receipt($payment)))->resolve(),
        ]);
    }
}
