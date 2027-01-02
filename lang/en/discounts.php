<?php

return [
    'created' => 'The discount was added.',
    'updated' => 'The discount was updated.',
    'activated' => 'The discount was turned on.',
    'stopped' => 'The discount was stopped. Centers that subscribed with it keep the price for their months.',
    'cannot_activate_overlap' => 'Another active discount on this plan covers some of these days. Stop it or change the dates.',
    'cannot_activate_price' => 'The discount price is no longer below the plan price. Change the discount price first.',
    'not_below_plan_price' => 'The :attribute must be below the plan price (:price EGP).',
    'plan_price_not_above' => 'The plan has an active discount at :price EGP. The :attribute must be higher, or stop the discount first.',
    'attributes' => [
        'plan' => 'plan',
        'price' => 'discount price',
        'starts_at' => 'first day of the discount',
        'ends_at' => 'last day of the discount',
        'months' => 'months at the discount price',
    ],
];
