<?php

return [
    'created' => 'Student added.',
    'updated' => 'Student updated.',
    'activated' => 'Student activated.',
    'deactivated' => 'Student deactivated. Their data and history are kept.',
    'guardian_required' => 'Add at least one guardian.',
    'phone_invalid' => 'The phone must be 11 digits starting with 010, 011, 012 or 015.',
    'duplicate_phone' => 'The same phone is used for more than one guardian.',
    'group_invalid' => 'The selected group does not exist.',
    'name_conflict' => 'The number :phone is already registered under the name “:name”.',
    'enrolled' => 'Student added to the group.',
    'already_enrolled' => 'The student is already in this group.',
    'fee_updated' => 'Special price updated.',
    'enrollment_ended' => 'The student left the group. History is kept.',
    'enrollment_ended_already' => 'This enrollment has already ended.',
    'attributes' => [
        'group' => 'group',
        'name' => 'student name',
        'guardians' => 'guardians',
        'guardian_name' => 'guardian name',
        'guardian_phone' => 'guardian phone',
        'primary_guardian' => 'primary guardian',
        'guardian_name_conflict' => 'name choice',
        'custom_fee' => 'custom fee',
    ],
];
