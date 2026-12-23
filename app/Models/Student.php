<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Enums\StudentStatus;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string|null $notes
 * @property StudentStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'notes', 'status'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use BelongsToOrganization, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StudentStatus::class,
        ];
    }

    /**
     * Students who belong in the attendance list of a session: enrolled in its group on its date and
     * active, plus anyone who already has an attendance record for it (for example a student stopped later).
     *
     * @param  Builder<Student>  $query
     */
    #[Scope]
    protected function onRosterOf(Builder $query, ClassSession $session): void
    {
        $date = $session->date->toDateString();

        $query
            ->whereHas('enrollments', fn ($enrollments) => $enrollments
                ->where('group_id', $session->group_id)
                ->whereDate('started_at', '<=', $date)
                ->where(fn ($period) => $period->whereNull('ended_at')->orWhereDate('ended_at', '>=', $date)))
            ->where(fn ($status) => $status
                ->where('status', StudentStatus::ACTIVE)
                ->orWhereHas('attendances', fn ($attendances) => $attendances->where('class_session_id', $session->id)));
    }

    /**
     * @return BelongsToMany<Guardian, $this, GuardianStudent>
     */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class)
            ->using(GuardianStudent::class)
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return BelongsToMany<Group, $this>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'enrollments');
    }

    /**
     * Enrollments that have not ended.
     *
     * @return HasMany<Enrollment, $this>
     */
    public function activeEnrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class)->whereNull('ended_at');
    }

    /**
     * Groups the student is currently enrolled in.
     *
     * @return BelongsToMany<Group, $this>
     */
    public function activeGroups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'enrollments')->wherePivotNull('ended_at');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return HasMany<Grade, $this>
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
