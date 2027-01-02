<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * One occurrence of a group's class. The table is class_sessions because
 * "sessions" is Laravel's own session store.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $group_id
 * @property Carbon $date
 * @property string $start_time
 * @property string $end_time
 * @property SessionStatus $status
 * @property SessionSource $source
 * @property int|null $rescheduled_from_id The postponed session this makeup replaces.
 * @property string|null $topic
 * @property string|null $homework
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read bool|null $attendances_exists
 */
#[Fillable(['group_id', 'date', 'start_time', 'end_time', 'status', 'source', 'rescheduled_from_id', 'topic', 'homework'])]
class ClassSession extends Model
{
    use BelongsToOrganization;

    protected $table = 'class_sessions';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => SessionStatus::class,
            'source' => SessionSource::class,
        ];
    }

    /**
     * Sessions that still take the teacher's time: planned or held. Cancelled and moved ones free it.
     *
     * @param  Builder<ClassSession>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('status', [SessionStatus::SCHEDULED, SessionStatus::HELD]);
    }

    /**
     * Sessions on the given date whose time range intersects start..end (times as H:i:s).
     * Sessions that only touch (one ends when the other starts) do not overlap.
     *
     * @param  Builder<ClassSession>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, string $date, string $start, string $end): void
    {
        $query->whereDate('date', $date)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);
    }

    /**
     * Attendance can be taken for a planned or held session, from its day on. Cancelled and moved sessions
     * never happened, and a future session has no attendance yet.
     */
    public function acceptsAttendance(): bool
    {
        return in_array($this->status, [SessionStatus::SCHEDULED, SessionStatus::HELD], true)
            && $this->date->lte(Carbon::today());
    }

    /**
     * The session whose students a change is about: this one, or its makeup when this one's day has already passed
     * (a session cancelled last week that gets a new date concerns the students of the new date).
     */
    public function sessionToAttend(): self
    {
        return $this->date->lt(Carbon::today()) ? ($this->makeup ?? $this) : $this;
    }

    /**
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * The postponed session this makeup replaces.
     *
     * @return BelongsTo<ClassSession, $this>
     */
    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rescheduled_from_id');
    }

    /**
     * The makeup that replaces this postponed session.
     *
     * @return HasOne<ClassSession, $this>
     */
    public function makeup(): HasOne
    {
        return $this->hasOne(self::class, 'rescheduled_from_id');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return HasMany<Charge, $this>
     */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }
}
