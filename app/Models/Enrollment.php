<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A student's membership in a group.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $student_id
 * @property int $group_id
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property int|null $custom_fee Piasters; null uses the group fee, 0 is an exemption.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['student_id', 'group_id', 'started_at', 'ended_at', 'custom_fee'])]
class Enrollment extends Model
{
    use BelongsToOrganization;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'ended_at' => 'date',
            'custom_fee' => 'integer',
        ];
    }

    /**
     * The special price is entered in pounds and stored in piasters; empty means the group fee, 0 an exemption.
     */
    public static function feeToPiasters(int|float|string|null $pounds): ?int
    {
        if ($pounds === null || $pounds === '') {
            return null;
        }

        return (int) round((float) $pounds * 100);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * @return HasMany<Charge, $this>
     */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }
}
