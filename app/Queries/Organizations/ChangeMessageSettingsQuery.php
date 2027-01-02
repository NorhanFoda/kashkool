<?php

namespace App\Queries\Organizations;

use App\Enums\ChangeNews;
use App\Enums\MessageType;
use App\Enums\Weekday;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * What the settings page needs to edit the messages about a changed session or group: the switch of each type and,
 * for each text, the one in use, the built-in one and its placeholders with a sample value each.
 */
final class ChangeMessageSettingsQuery
{
    /**
     * @return list<array{
     *     type: string,
     *     enabled: bool,
     *     texts: list<array{
     *         key: string,
     *         label: string,
     *         template: string,
     *         default_template: string,
     *         placeholders: list<array{key: string, label: string, sample: string}>
     *     }>
     * }>
     */
    public function __invoke(User $user): array
    {
        $organization = Organization::query()->whereKey($user->organization_id)->firstOrFail();
        $samples = $this->samples($organization);
        $settings = [];

        foreach ([MessageType::SESSION_CHANGE, MessageType::GROUP_CHANGE] as $type) {
            $texts = [];

            foreach (ChangeNews::cases() as $news) {
                if ($news->messageType() !== $type) {
                    continue;
                }

                $placeholders = [];

                foreach ($news->placeholders() as $name) {
                    $label = __('messages.placeholders.'.$name);

                    $placeholders[] = [
                        'key' => '{'.$name.'}',
                        'label' => is_string($label) ? $label : $name,
                        'sample' => $samples[$name],
                    ];
                }

                $texts[] = [
                    'key' => $news->value,
                    'label' => $news->label(),
                    'template' => $organization->messageTemplate($news),
                    'default_template' => Organization::defaultTemplate($news),
                    'placeholders' => $placeholders,
                ];
            }

            $settings[] = ['type' => $type->value, 'enabled' => $organization->notificationEnabled($type), 'texts' => $texts];
        }

        return $settings;
    }

    /**
     * @return array<string, string>
     */
    private function samples(Organization $organization): array
    {
        $day = Carbon::today()->addDay();
        $new = Carbon::today()->addDays(3);
        $label = fn (Carbon $date): string => Weekday::from($date->dayOfWeek)->label();

        return [
            'student' => 'أحمد',
            'group' => 'رياضيات',
            'day' => $label($day),
            'date' => $day->format('d/m/Y'),
            'time' => '4:00 مساءً',
            'new_day' => $label($new),
            'new_date' => $new->format('d/m/Y'),
            'new_time' => '5:30 مساءً',
            'schedule' => "- السبت من 4:00 مساءً لـ 5:30 مساءً\n- الاثنين من 4:00 مساءً لـ 5:30 مساءً",
            'next_session' => 'يوم '.$label($new).' '.$new->format('d/m/Y').' الساعة 4:00 مساءً',
            'center' => $organization->name,
        ];
    }
}
