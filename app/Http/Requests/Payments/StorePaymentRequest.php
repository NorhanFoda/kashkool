<?php

namespace App\Http\Requests\Payments;

use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_at' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'amount' => __('payments.attributes_amount'),
            'discount' => __('payments.attributes_discount'),
            'method' => __('payments.attributes_method'),
            'paid_at' => __('payments.attributes_paid_at'),
        ];
    }

    /**
     * The amount is typed in pounds and stored in piasters.
     */
    public function amountInPiasters(): int
    {
        return (int) round((float) $this->validated('amount') * 100);
    }

    public function discountInPiasters(): int
    {
        return (int) round((float) $this->validated('discount') * 100);
    }

    public function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::from($this->validated('method'));
    }

    /**
     * The chosen day with the current time, or now when no day was sent.
     */
    public function paidAt(): CarbonInterface
    {
        $day = $this->validated('paid_at');

        return $day === null ? now() : Carbon::parse($day)->setTimeFrom(now());
    }
}
