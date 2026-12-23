<?php

namespace App\Queries\Organizations;

use App\Enums\MessageType;
use App\Enums\Weekday;
use App\Models\Message;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * What the settings page needs to edit the message texts: the text in use and the built-in one for each
 * type, and the placeholders with a sample value each, for the preview.
 */
final class MessageTemplatesQuery
{
    /**
     * @return array{
     *     templates: array{absence: string, lateness: string},
     *     defaults: array{absence: string, lateness: string},
     *     placeholders: list<array{key: string, label: string, sample: string}>
     * }
     */
    public function __invoke(User $user): array
    {
        $organization = Organization::query()->whereKey($user->organization_id)->firstOrFail();
        $today = Carbon::today();

        $samples = [
            'student' => 'أحمد',
            'group' => 'رياضيات',
            'day' => Weekday::from($today->dayOfWeek)->label(),
            'date' => $today->format('d/m/Y'),
            'center' => $organization->name,
        ];

        $placeholders = [];

        foreach (Message::PLACEHOLDERS as $name) {
            $label = __('messages.placeholders.'.$name);

            $placeholders[] = [
                'key' => '{'.$name.'}',
                'label' => is_string($label) ? $label : $name,
                'sample' => $samples[$name],
            ];
        }

        return [
            'templates' => [
                'absence' => $organization->messageTemplate(MessageType::ABSENCE),
                'lateness' => $organization->messageTemplate(MessageType::LATENESS),
            ],
            'defaults' => [
                'absence' => Organization::defaultTemplate(MessageType::ABSENCE),
                'lateness' => Organization::defaultTemplate(MessageType::LATENESS),
            ],
            'placeholders' => $placeholders,
        ];
    }
}
