<?php

return [
    'assigned' => 'The subscription was recorded.',
    'renewed' => 'The subscription was renewed for a new month.',
    'cancelled' => 'The subscription was cancelled.',
    'restored' => 'The period was restored.',
    'cannot_restore' => 'This period cannot be restored: it must be cancelled and not ended, and the center must have no other running period.',
    'trial_updated' => 'The trial length was updated.',
    'already_active' => 'The center has a paid month that has not ended yet. Renew it when it ends.',
    'cannot_renew' => 'This subscription cannot be renewed: it must be the latest paid month of the center.',
    'already_cancelled' => 'This subscription is already cancelled.',
    'no_running_trial' => 'The center has no running trial. If its trial ended, record a subscription.',
    'suspended' => 'The center\'s account was suspended.',
    'resumed' => 'The suspension was lifted.',
    'not_suspended' => 'The center is not suspended.',
    'whatsapp_text' => 'I own ":center" and I want to subscribe to Kashkool.',
    'invalid_plan' => 'Choose an active plan.',
    'limit_reached' => [
        'students' => 'You reached the limit of the ":plan" plan: :limit active students. Stop a student who no longer attends, or move to a bigger plan to add or turn on more.',
        'groups' => 'You reached the limit of the ":plan" plan: :limit active groups. Stop a group that no longer runs, or move to a bigger plan to add or turn on more.',
    ],
    'attributes' => [
        'plan' => 'plan',
        'starts_on' => 'start date',
        'reason' => 'suspension reason',
        'contact' => 'contact details',
        'days' => 'trial days',
    ],
];
