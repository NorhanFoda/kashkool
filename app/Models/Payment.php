<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Money received against a charge. Partial payments are allowed.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $charge_id
 * @property int $amount Piasters.
 * @property int $discount Piasters.
 * @property PaymentMethod $method
 * @property string $receipt_no
 * @property Carbon $paid_at
 * @property int|null $received_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['charge_id', 'amount', 'discount', 'method', 'receipt_no', 'paid_at', 'received_by'])]
class Payment extends Model
{
    use BelongsToOrganization;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'discount' => 'integer',
            'method' => PaymentMethod::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Charge, $this>
     */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
