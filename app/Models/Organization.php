<?php

namespace App\Models;

use App\Enums\MessageType;
use App\Enums\OrganizationType;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The tenant account that owns all data.
 *
 * @property int $id
 * @property string $name
 * @property OrganizationType $type
 * @property string|null $phone
 * @property string $plan
 * @property array<string, mixed>|null $settings Notification toggles and reminder intervals.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'type', 'phone', 'plan', 'settings'])]
class Organization extends Model
{
    public const REMINDER_BEFORE_DAYS = 3;

    public const REMINDER_AFTER_DAYS = 2;

    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OrganizationType::class,
            'settings' => 'array',
        ];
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
