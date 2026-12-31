<?php

namespace App\Models;

use App\Concerns\HasFilter;
use App\Enums\MessageType;
use App\Enums\OrganizationType;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * The tenant account that owns all data.
 *
 * @property int $id
 * @property string $name
 * @property OrganizationType $type
 * @property string|null $phone
 * @property array<string, mixed>|null $settings Notification toggles and reminder intervals.
 * @property Carbon|null $suspended_at Set while the super admin has stopped the account by hand.
 * @property string|null $suspension_reason Shown to the center while it is suspended.
 * @property string|null $suspension_contact Contact details shown to the center while it is suspended.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $groups_count Set by the organizations queries (withCount).
 * @property-read int|null $students_count Set by the organizations queries (withCount).
 * @property-read int|null $assistants_count Set by the organizations queries (withCount).
 * @property-read Subscription|null $subscription The latest period that is not cancelled.
 */
#[Fillable(['name', 'type', 'phone', 'settings'])]
class Organization extends Model
{
    public const REMINDER_BEFORE_DAYS = 3;

    public const REMINDER_AFTER_DAYS = 2;

    /** @use HasFactory<OrganizationFactory> */
    use HasFactory, HasFilter;

    /**
     * The filters of the centers list; each name is a filter<Name> scope (search comes from HasFilter).
     *
     * @var list<string>
     */
    protected array $filters = ['search', 'subscription'];

    /**
     * The columns of the search filter: the center's name and phone and its owner's name, email and phone.
     *
     * @var list<string>
     */
    protected array $searchable = ['name', 'phone', 'owner.name', 'owner.email', 'owner.phone'];

    /**
     * Centers by their subscription today: trial, active, expired (had one, none covers today), none (never had one) or suspended by hand.
     *
     * @param  Builder<Organization>  $query
     */
    #[Scope]
    protected function filterSubscription(Builder $query, string $state): void
    {
        if (in_array($state, [SubscriptionStatus::TRIAL->value, SubscriptionStatus::ACTIVE->value], true)) {
            $query->whereHas('subscriptions', fn ($periods) => $periods->covering()->where('status', $state));
        } elseif ($state === SubscriptionStatus::EXPIRED->value) {
            $query->has('subscriptions')->whereDoesntHave('subscriptions', fn ($periods) => $periods->covering());
        } elseif ($state === 'none') {
            $query->doesntHave('subscriptions');
        } elseif ($state === 'suspended') {
            $query->whereNotNull('suspended_at');
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OrganizationType::class,
            'settings' => 'array',
            'suspended_at' => 'datetime',
        ];
    }

    /**
     * Whether the super admin has stopped this account by hand.
     */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * Whether messages of this type are prepared. Every type is on until the owner switches it off.
     */
    public function notificationEnabled(MessageType $type): bool
    {
        return (bool) data_get($this->settings, 'notifications.'.$type->value, true);
    }

    /**
     * The text of a message type: the one the owner wrote, or the default.
     */
    public function messageTemplate(MessageType $type): string
    {
        $custom = data_get($this->settings, 'notifications.templates.'.$type->value);

        return is_string($custom) && trim($custom) !== '' ? $custom : self::defaultTemplate($type);
    }

    /**
     * The built-in text of a message type. Always Arabic, whatever the app language.
     */
    public static function defaultTemplate(MessageType $type): string
    {
        $text = __('messages.'.$type->value, [], 'ar');

        return is_string($text) ? $text : '';
    }

    /**
     * Days before the due date and days after it on which a payment reminder is prepared.
     *
     * @return array{before: int, after: int}
     */
    public function reminderDays(): array
    {
        return [
            'before' => (int) data_get($this->settings, 'reminders.before_days', self::REMINDER_BEFORE_DAYS),
            'after' => (int) data_get($this->settings, 'reminders.after_days', self::REMINDER_AFTER_DAYS),
        ];
    }

    /**
     * The absence and lateness toggles.
     *
     * @return array{absence: bool, lateness: bool}
     */
    public function notificationSettings(): array
    {
        return [
            'absence' => $this->notificationEnabled(MessageType::ABSENCE),
            'lateness' => $this->notificationEnabled(MessageType::LATENESS),
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The owner of the center (the account that signed it up).
     *
     * @return HasOne<User, $this>
     */
    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', UserRole::OWNER);
    }

    /**
     * Every monthly period of the center, trial included.
     *
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The notifications the super admin got about this center.
     *
     * @return HasMany<AdminNotification, $this>
     */
    public function adminNotifications(): HasMany
    {
        return $this->hasMany(AdminNotification::class);
    }

    /**
     * The latest period that is not cancelled: the one that shows where the center stands.
     *
     * @return HasOne<Subscription, $this>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->ofMany(
            ['ends_at' => 'max', 'id' => 'max'],
            fn ($periods) => $periods->where('status', '!=', SubscriptionStatus::CANCELLED),
        );
    }

    /**
     * @return HasMany<Group, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * @return HasMany<Guardian, $this>
     */
    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }
}
