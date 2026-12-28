<?php

namespace App\Queries\Organizations;

use App\Enums\MessageType;
use App\Models\Message;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * What the settings page needs to edit the payment reminders: the switch, the two intervals, the text in use
 * and the built-in one, and the placeholders of this message with a sample value each.
 */
final class PaymentReminderSettingsQuery
{
    /**
     * @return array{
     *     enabled: bool,
     *     before_days: int,
     *     after_days: int,
     *     template: string,
     *     default_template: string,
     *     placeholders: list<array{key: string, label: string, sample: string}>
     * }
     */
    public function __invoke(User $user): array
    {
        $organization = Organization::query()->whereKey($user->organization_id)->firstOrFail();
        $days = $organization->reminderDays();

        $samples = [
            'student' => 'أحمد',
            'group' => 'رياضيات',
            'amount' => '300',
            'due_date' => Carbon::today()->addDays($days['before'])->format('d/m/Y'),
            'center' => $organization->name,
        ];

        $placeholders = [];

        foreach (Message::REMINDER_PLACEHOLDERS as $name) {
            $label = __('messages.placeholders.'.$name);

            $placeholders[] = [
                'key' => '{'.$name.'}',
                'label' => is_string($label) ? $label : $name,
                'sample' => $samples[$name],
            ];
        }

        return [
            'enabled' => $organization->notificationEnabled(MessageType::PAYMENT_REMINDER),
            'before_days' => $days['before'],
            'after_days' => $days['after'],
            'template' => $organization->messageTemplate(MessageType::PAYMENT_REMINDER),
            'default_template' => Organization::defaultTemplate(MessageType::PAYMENT_REMINDER),
            'placeholders' => $placeholders,
        ];
    }
}
