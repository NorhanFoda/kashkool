<?php

return [
    'monthly' => 'Fee for :month',
    'session' => 'Session on :date',
    'recorded' => 'The payment was recorded.',
    'not_recorded' => 'The payment could not be recorded. The amount with the discount is more than what is left, or there is no amount.',
    'status' => [
        'paid' => 'Paid',
        'partial' => 'Partly paid',
        'unpaid' => 'Unpaid',
    ],
    'attributes_amount' => 'amount',
    'attributes_discount' => 'discount',
    'attributes_method' => 'payment method',
    'attributes_paid_at' => 'payment date',
    'reminders_prepared' => '{0} No message was prepared.|{1} One reminder was prepared.|[2,*] :count reminders were prepared.',
    'reminder_none' => 'No reminder was prepared: the charge is fully paid or the student has no guardian.',
    'reminder_opted_out' => 'The guardian asked to stop messages, so the reminder was skipped.',
    'age' => ['all' => 'Any age', 'week' => 'Up to a week', 'month' => 'A week to a month', 'older' => 'Over a month'],
    'generated' => '{0} No new charges.|{1} One new charge was created.|[2,*] :count new charges were created.',
];
