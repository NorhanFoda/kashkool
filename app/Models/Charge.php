<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Enums\ChargeKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * What a student owes. Payments are recorded separately.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $enrollment_id
 * @property ChargeKind $kind
 * @property Carbon|null $period First day of the month, monthly charges only.
 * @property int|null $class_session_id Per-session charges only.
 * @property int $amount Piasters.
 * @property Carbon $due_date
 * @property-read int|null $paid_amount Money received (piasters); set by withSum('payments as paid_amount', 'amount').
 * @property-read int|null $discount_amount Discounts given (piasters); set by withSum('payments as discount_amount', 'discount').
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['enrollment_id', 'kind', 'period', 'class_session_id', 'amount', 'due_date'])]
class Charge extends Model
{
    use BelongsToOrganization;

    public const SETTLED_SQL = '(select coalesce(sum(payments.amount + payments.discount), 0) from payments where payments.charge_id = charges.id)';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ChargeKind::class,
            'period' => 'date',
            'amount' => 'integer',
            'due_date' => 'date',
        ];
    }

    /**
     * Charges with something left to pay.
     *
     * @param  Builder<Charge>  $query
     */
    #[Scope]
    protected function unsettled(Builder $query): void
    {
        $query->whereRaw('charges.amount > '.self::SETTLED_SQL);
    }

    /**
     * Charges paid in full (money plus discounts).
     *
     * @param  Builder<Charge>  $query
     */
    #[Scope]
    protected function settled(Builder $query): void
    {
        $query->whereRaw('charges.amount <= '.self::SETTLED_SQL);
    }

    /**
     * Unpaid charges whose due date has passed.
     *
     * @param  Builder<Charge>  $query
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->unsettled()->whereDate('charges.due_date', '<', today()->toDateString());
    }

    /**
     * @param  Builder<Charge>  $query
     */
    #[Scope]
    protected function orderByBalance(Builder $query, string $direction = 'desc'): void
    {
        $query->orderByRaw('(charges.amount - '.self::SETTLED_SQL.') '.($direction === 'asc' ? 'asc' : 'desc'));
    }

    /**
     * Money received plus discounts given. Needs the paid_amount and discount_amount sums to be loaded.
     */
    public function settledAmount(): int
    {
        return (int) $this->paid_amount + (int) $this->discount_amount;
    }

    /**
     * What is still owed, in piasters. Needs the paid_amount and discount_amount sums to be loaded.
     */
    public function balance(): int
    {
        return max(0, $this->amount - $this->settledAmount());
    }

    /**
     * Text that says what the charge is for.
     */
    public function description(): string
    {
        $text = $this->kind === ChargeKind::MONTHLY
            ? __('payments.monthly', ['month' => $this->period?->format('Y-m') ?? ''])
            : __('payments.session', ['date' => $this->due_date->toDateString()]);

        return is_string($text) ? $text : '';
    }

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
