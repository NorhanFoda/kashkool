<?php

namespace App\Models;

use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * What the product owner sells to a center. Global: it has no organization.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property int $price Piasters per month.
 * @property int $trial_days
 * @property int|null $student_limit Empty = unlimited.
 * @property int|null $group_limit Empty = unlimited.
 * @property bool $is_active
 * @property bool $is_default
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description', 'price', 'trial_days', 'student_limit', 'group_limit', 'is_active', 'is_default', 'sort_order'])]
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'trial_days' => 'integer',
            'student_limit' => 'integer',
            'group_limit' => 'integer',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The discount a center gets when it subscribes today. There is at most one: discounts of a plan never overlap.
     *
     * @return HasOne<PlanDiscount, $this>
     */
    public function runningDiscount(): HasOne
    {
        $today = today()->toDateString();

        return $this->hasOne(PlanDiscount::class)
            ->where('is_active', true)
            ->where('starts_at', '<=', $today)
            ->where('ends_at', '>=', $today);
    }
}
