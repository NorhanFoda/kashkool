<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Enums\FeeType;
use App\Enums\GroupStatus;
use Carbon\CarbonInterface;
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
 * @property CarbonInterface $starts_on First day of the term; sessions are prepared from here.
 * @property int $term_months Length of the term. Sessions stop at the end of it until the teacher renews it.
 * @property GroupStatus $status Only active groups count in the plan's limit, get sessions and get monthly fees.
 * @property bool $reschedule_pending The weekly times changed and nobody was told yet; told when the stopped group is back.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string|null $next_session_date Set by the groups index query (withMin).
 */
#[Fillable(['name', 'subject', 'level', 'fee_type', 'fee_amount', 'due_day', 'starts_on', 'term_months'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use BelongsToOrganization, HasFactory;

    /**
     * A new group is active before it is read back from the database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fee_type' => FeeType::class,
            'fee_amount' => 'integer',
            'due_day' => 'integer',
            'starts_on' => 'date',
            'term_months' => 'integer',
            'status' => GroupStatus::class,
            'reschedule_pending' => 'boolean',
        ];
    }

    /**
     * Last day of the term: the day before the same date, term_months later.
     */
    public function endsOn(): CarbonInterface
    {
        return $this->starts_on->toImmutable()->addMonthsNoOverflow($this->term_months)->subDay();
    }

    public function isActive(): bool
    {
        return $this->status === GroupStatus::ACTIVE;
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
