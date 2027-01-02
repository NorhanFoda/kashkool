<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Concerns\HasFilter;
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
 * @property-read string|null $score The grade of one exam; set by ExamRosterQuery.
 * @property-read bool $was_absent Absent from a session of the exam's group on the exam date; set by ExamRosterQuery.
 * @property-read array<string, mixed> $figures The monthly report figures of the student; set by MonthlyReportQuery.
 * @property-read int|null $guardians_count Set by withCount('guardians').
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'notes', 'status'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use BelongsToOrganization, HasFactory, HasFilter;

    /**
     * The filters of the students list; each name is a scope below.
     *
     * @var list<string>
     */
    protected array $filters = ['search', 'status'];

    /**
     * The columns of the search filter: the student's name and the guardians' names and phones.
     *
     * @var list<string>
     */
    protected array $searchable = ['name', 'guardians.name', 'guardians.phone'];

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
     * Students with this status; any other value (such as "all") leaves the list unfiltered.
     *
     * @param  Builder<Student>  $query
     */
    #[Scope]
    protected function filterStatus(Builder $query, StudentStatus|string $status): void
    {
        $status = $status instanceof StudentStatus ? $status : StudentStatus::tryFrom($status);

        if ($status !== null) {
            $query->where('status', $status);
        }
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
     * Active students whose enrollment in the group has not ended.
     *
     * @param  Builder<Student>  $query
     */
    #[Scope]
    protected function enrolledNowIn(Builder $query, Group $group): void
    {
        $query->where('status', StudentStatus::ACTIVE)
            ->whereHas('enrollments', fn ($enrollments) => $enrollments
                ->where('group_id', $group->id)
                ->where(fn ($period) => $period->whereNull('ended_at')->orWhereDate('ended_at', '>=', today()->toDateString())));
    }

    /**
     * Students who belong in the grade list of an exam: active and enrolled in its group on its date,
     * plus anyone who already has a grade for it (for example a student stopped later).
     *
     * @param  Builder<Student>  $query
     */
    #[Scope]
    protected function onRosterOfExam(Builder $query, Exam $exam): void
    {
        $date = $exam->date->toDateString();

        $query->where(fn ($roster) => $roster
            ->where(fn ($enrolled) => $enrolled
                ->where('status', StudentStatus::ACTIVE)
                ->whereHas('enrollments', fn ($enrollments) => $enrollments
                    ->where('group_id', $exam->group_id)
                    ->whereDate('started_at', '<=', $date)
                    ->where(fn ($period) => $period->whereNull('ended_at')->orWhereDate('ended_at', '>=', $date))))
            ->orWhereHas('grades', fn ($grades) => $grades->where('exam_id', $exam->id)));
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
