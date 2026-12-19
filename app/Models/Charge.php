<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Enums\ChargeKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['enrollment_id', 'kind', 'period', 'class_session_id', 'amount', 'due_date'])]
class Charge extends Model
{
    use BelongsToOrganization;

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
