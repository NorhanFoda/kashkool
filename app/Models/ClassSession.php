<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Enums\SessionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 * @property string|null $topic
 * @property string|null $homework
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read bool|null $attendances_exists
 */
#[Fillable(['group_id', 'date', 'start_time', 'end_time', 'status', 'topic', 'homework'])]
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
        ];
    }

    /**
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return HasMany<Charge, $this>
     */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }
}
