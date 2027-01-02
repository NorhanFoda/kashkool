<?php

namespace App\Actions\Organizations;

use App\Actions\Messages\PrepareRecentAttendanceMessages;
use App\Actions\Messages\RefreshChangeMessages;
use App\Enums\ChangeNews;
use App\Enums\MessageType;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Arr;

/**
 * Switches the absence, lateness, payment reminder and change (session or group) messages of the user's organization on or off and stores
 * the texts the owner wrote for them, plus the days before and after the due date on which reminders are prepared.
 * A text that is empty or equal to the built-in one is not stored, so the default (and any later improvement of it) applies.
 */
class UpdateNotificationSettings
{
    public function __construct(
        private readonly PrepareRecentAttendanceMessages $prepareMessages,
        private readonly RefreshChangeMessages $refreshChangeMessages,
    ) {}

    /**
     * @param  array{enabled: bool, before_days: int, after_days: int, template: string|null}|null  $reminders  Null leaves the payment reminder settings as they are.
     * @param  array{session_change: bool, group_change: bool, templates: array<string, string|null>}|null  $changes  Null leaves the change messages as they are; templates are keyed by the ChangeNews value.
     */
    public function handle(User $user, bool $absence, bool $lateness, ?string $absenceTemplate = null, ?string $latenessTemplate = null, ?array $reminders = null, ?array $changes = null): Organization
    {
        $organization = Organization::query()->whereKey($user->organization_id)->firstOrFail();

        $settings = $organization->settings ?? [];
        data_set($settings, 'notifications.absence', $absence);
        data_set($settings, 'notifications.lateness', $lateness);

        $texts = [
            MessageType::ABSENCE->value => $this->custom(MessageType::ABSENCE, $absenceTemplate),
            MessageType::LATENESS->value => $this->custom(MessageType::LATENESS, $latenessTemplate),
        ];

        if ($reminders !== null) {
            data_set($settings, 'notifications.payment_reminder', $reminders['enabled']);
            data_set($settings, 'reminders.before_days', $reminders['before_days']);
            data_set($settings, 'reminders.after_days', $reminders['after_days']);
            $texts[MessageType::PAYMENT_REMINDER->value] = $this->custom(MessageType::PAYMENT_REMINDER, $reminders['template']);
        }

        if ($changes !== null) {
            data_set($settings, 'notifications.session_change', $changes['session_change']);
            data_set($settings, 'notifications.group_change', $changes['group_change']);

            foreach (ChangeNews::cases() as $news) {
                $texts[$news->value] = $this->custom($news, $changes['templates'][$news->value] ?? null);
            }
        }

        // Texts this form did not send stay as they are.
        $templates = array_filter(
            [...(array) data_get($settings, 'notifications.templates', []), ...$texts],
            fn (mixed $text): bool => $text !== null,
        );

        if ($templates === []) {
            Arr::forget($settings, 'notifications.templates');
        } else {
            data_set($settings, 'notifications.templates', $templates);
        }

        $organization->settings = $settings;
        $organization->save();

        // Messages nobody opened yet follow the new switches and texts.
        $this->prepareMessages->handle();
        $this->refreshChangeMessages->handle($organization);

        return $organization;
    }

    private function custom(MessageType|ChangeNews $type, ?string $text): ?string
    {
        $text = $text === null ? '' : trim(str_replace("\r\n", "\n", $text));

        return $text === '' || $text === Organization::defaultTemplate($type) ? null : $text;
    }
}
