<?php

namespace App\Actions\Payments;

use App\Actions\Messages\CancelPaymentReminders;
use App\Enums\PaymentMethod;
use App\Models\Charge;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Records money received against a charge, in full or in part, with an optional discount, and gives it
 * the next receipt number of the center (000001, 000002, ...). A charge paid in full loses its unopened reminders.
 */
class RecordPayment
{
    public function __construct(private readonly CancelPaymentReminders $cancelReminders) {}

    /**
     * Returns null when nothing was saved: the amount plus the discount is zero or more than what is left.
     *
     * @param  int  $amount  Piasters received.
     * @param  int  $discount  Piasters forgiven; it counts as settled like money does.
     */
    public function handle(Charge $charge, int $amount, int $discount, PaymentMethod $method, CarbonInterface $paidAt, User $user): ?Payment
    {
        return DB::transaction(function () use ($charge, $amount, $discount, $method, $paidAt, $user): ?Payment {
            // Locking the charge makes two payments at the same moment add up instead of overpaying it.
            $current = Charge::query()->whereKey($charge->getKey())->lockForUpdate()->first();

            if ($current === null) {
                return null;
            }

            $settled = (int) Payment::query()
                ->where('charge_id', $current->id)
                ->selectRaw('coalesce(sum(amount + discount), 0) as total')
                ->value('total');

            $total = $amount + $discount;

            if ($amount < 0 || $discount < 0 || $total <= 0 || $total > $current->amount - $settled) {
                return null;
            }

            $payment = Payment::create([
                'charge_id' => $current->id,
                'amount' => $amount,
                'discount' => $discount,
                'method' => $method,
                'receipt_no' => $this->nextReceiptNumber($current->organization_id),
                'paid_at' => $paidAt,
                'received_by' => $user->id,
            ]);

            // Reminders stop once the charge is paid in full.
            if ($total === $current->amount - $settled) {
                $this->cancelReminders->handle($current);
            }

            return $payment;
        });
    }

    /**
     * Receipts are numbered per center. The center's row is locked so two payments cannot take the same number.
     */
    private function nextReceiptNumber(int $organizationId): string
    {
        Organization::query()->whereKey($organizationId)->lockForUpdate()->first();

        $count = Payment::query()->where('organization_id', $organizationId)->count();

        return str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
    }
}
