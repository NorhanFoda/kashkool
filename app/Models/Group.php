<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Enums\FeeType;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A class with a fixed weekly schedule and one fee plan.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $subject
 * @property string|null $level
 * @property FeeType $fee_type
 * @property int $fee_amount Piasters.
 * @property int|null $due_day Last day to pay (1 to 7) in the month after the one the fee covers; monthly fees only.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string|null $next_session_date Set by the groups index query (withMin).
 */
#[Fillable(['name', 'subject', 'level', 'fee_type', 'fee_amount', 'due_day'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use BelongsToOrganization, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fee_type' => FeeType::class,
            'fee_amount' => 'integer',
            'due_day' => 'integer',
        ];
    }

    /**
     * @return HasMany<GroupSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(GroupSchedule::class);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return BelongsToMany<Student, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'enrollments');
    }

    /**
     * @return HasMany<ClassSession, $this>
     */
    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /**
     * @return HasMany<Exam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
