<?php

namespace App\Models;

use App\Concerns\HasFilter;
use App\Enums\AdminNotificationType;
use Database\Factories\AdminNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A notification for the super admin. Global: it has no tenant scope, and it stays after its center is deleted.
 *
 * @property int $id
 * @property int|null $organization_id Empty after the center is deleted.
 * @property string $organization_name Kept so the notification still names a deleted center.
 * @property AdminNotificationType $type
 * @property array<string, mixed>|null $data Plan, dates and the owner's contact details.
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'organization_name', 'type', 'data', 'read_at'])]
class AdminNotification extends Model
{
    /** @use HasFactory<AdminNotificationFactory> */
    use HasFactory, HasFilter;

    /**
     * The filters of the notifications list; each name is a filter<Name> scope.
     *
     * @var list<string>
     */
    protected array $filters = ['status'];

    /**
     * @var list<string>
     */
    protected array $searchable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AdminNotificationType::class,
            'data' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    /**
     * @param  Builder<AdminNotification>  $query
     */
    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    /**
     * Unread or read notifications; any other value leaves the list unfiltered.
     *
     * @param  Builder<AdminNotification>  $query
     */
    #[Scope]
    protected function filterStatus(Builder $query, string $status): void
    {
        match ($status) {
            'unread' => $query->whereNull('read_at'),
            'read' => $query->whereNotNull('read_at'),
            default => null,
        };
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
