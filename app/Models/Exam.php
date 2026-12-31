<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Concerns\HasFilter;
use Database\Factories\ExamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $group_id
 * @property string $title
 * @property Carbon $date
 * @property int $max_score
 * @property string|null $paper_path Where the attached PDF lives on the private disk.
 * @property string|null $paper_name The original file name, for display only.
 * @property int|null $paper_size Bytes.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['group_id', 'title', 'date', 'max_score'])]
class Exam extends Model
{
    /** @use HasFactory<ExamFactory> */
    use BelongsToOrganization, HasFactory, HasFilter;

    /**
     * The filters of the exams list; each name is a filter<Name> scope.
     *
     * @var list<string>
     */
    protected array $filters = ['group'];

    /**
     * Exams of one group.
     *
     * @param  Builder<Exam>  $query
     */
    #[Scope]
    protected function filterGroup(Builder $query, int $groupId): void
    {
        $query->where('group_id', $groupId);
    }

    /** The private disk that holds the attached PDF exams. */
    public const string PAPER_DISK = 'local';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'max_score' => 'integer',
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
     * @return HasMany<Grade, $this>
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * @return HasMany<ExamQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('position')->orderBy('id');
    }
}
