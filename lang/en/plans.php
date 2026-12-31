<?php

return [
    'created' => 'The plan was added.',
    'updated' => 'The plan was updated.',
    'deleted' => 'The plan was deleted.',
    'cannot_delete_default' => 'The default plan cannot be deleted. Make another plan the default first.',
    'cannot_delete_subscriptions' => 'A plan that has subscriptions cannot be deleted. Deactivate it instead.',
    'default_must_be_active' => 'The default plan must be active.',
    'keep_one_default' => 'One plan must stay the default. Make another plan the default instead of unticking this one.',
    'attributes' => [
        'name' => 'plan name',
        'description' => 'description',
        'price' => 'monthly price',
        'trial_days' => 'trial days',
        'student_limit' => 'student limit',
        'group_limit' => 'group limit',
        'sort_order' => 'order',
    ],
];
