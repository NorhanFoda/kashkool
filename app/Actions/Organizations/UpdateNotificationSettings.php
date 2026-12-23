<?php

namespace App\Actions\Organizations;

use App\Actions\Messages\PrepareRecentAttendanceMessages;
use App\Enums\MessageType;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Arr;

/**
 * Switches the absence and lateness messages of the user's organization on or off and stores the texts the
 * owner wrote for them. A text that is empty or equal to the built-in one is not stored, so the default
 * (and any later improvement of it) applies.
 */
class UpdateNotificationSettings
{
    public function __construct(private readonly PrepareRecentAttendanceMessages $prepareMessages) {}

    public function handle(User $user, bool $absence, bool $lateness, ?string $absenceTemplate = null, ?string $latenessTemplate = null): Organization
    {
        $organization = Organization::query()->whereKey($user->organization_id)->firstOrFail();

        $settings = $organization->settings ?? [];
        data_set($settings, 'notifications.absence', $absence);
        data_set($settings, 'notifications.lateness', $lateness);

        $templates = array_filter([
            MessageType::ABSENCE->value => $this->custom(MessageType::ABSENCE, $absenceTemplate),
            MessageType::LATENESS->value => $this->custom(MessageType::LATENESS, $latenessTemplate),
        ], fn (?string $text): bool => $text !== null);

        if ($templates === []) {
            Arr::forget($settings, 'notifications.templates');
        } else {
            data_set($settings, 'notifications.templates', $templates);
        }

        $organization->settings = $settings;
        $organization->save();

        // Messages nobody opened yet follow the new switches and texts.
        $this->prepareMessages->handle();

        return $organization;
    }

    private function custom(MessageType $type, ?string $text): ?string
    {
        $text = $text === null ? '' : trim(str_replace("\r\n", "\n", $text));

        return $text === '' || $text === Organization::defaultTemplate($type) ? null : $text;
    }
}
