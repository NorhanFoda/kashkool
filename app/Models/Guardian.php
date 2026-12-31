<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Concerns\HasFilter;
use Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A contact record, never a login. Unique per organization and phone.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $phone E.164.
 * @property string|null $relation
 * @property Carbon|null $opted_out_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'phone', 'relation', 'opted_out_at'])]
class Guardian extends Model
{
    /** Egyptian mobile as typed locally, English digits only. */
    public const LOCAL_PHONE_PATTERN = '/^01[0125]\d{8}$/';

    /** @use HasFactory<GuardianFactory> */
    use BelongsToOrganization, HasFactory, HasFilter;

    /**
     * The filters of the guardians list; each name is a filter<Name> scope (search comes from HasFilter).
     *
     * @var list<string>
     */
    protected array $filters = ['search'];

    /**
     * The columns of the search filter.
     *
     * @var list<string>
     */
    protected array $searchable = ['name', 'phone'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opted_out_at' => 'datetime',
        ];
    }

    /**
     * Guardians who may still receive messages.
     *
     * @param  Builder<Guardian>  $query
     */
    #[Scope]
    protected function reachable(Builder $query): void
    {
        $query->whereNull('opted_out_at');
    }

    /**
     * Converts an Egyptian mobile number typed locally (01012345678) to E.164 (+201012345678).
     */
    public static function toE164(string $localPhone): string
    {
        return '+20'.ltrim($localPhone, '0');
    }

    /**
     * The phone as it is typed in Egypt (01012345678).
     */
    public function localPhone(): string
    {
        return '0'.substr($this->phone, 3);
    }

    public function hasOptedOut(): bool
    {
        return $this->opted_out_at !== null;
    }

    /**
     * @return BelongsToMany<Student, $this, GuardianStudent>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)
            ->using(GuardianStudent::class)
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
