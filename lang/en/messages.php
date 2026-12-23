<?php

return [
    // The texts that go to guardians are always the Arabic ones (lang/ar/messages.php).
    'absence' => "{student} was absent from {group} on {day} {date}.\n{center}",
    'lateness' => "{student} was late to {group} on {day} {date}.\n{center}",

    'prepared' => '{0} No new messages to prepare.|{1} One message prepared.|[2,*] :count messages prepared.',
    'not_updated' => 'The status of this message cannot be changed.',
    'opted_out' => 'This guardian asked to stop messages, so the message was skipped and will not be sent.',
    'unknown_placeholder' => 'The text has unknown placeholders: :names. Use only the ones in the list.',
    'placeholders' => [
        'student' => 'Student name',
        'group' => 'Group name',
        'day' => 'Day',
        'date' => 'Date',
        'center' => 'Center name',
    ],
    'attributes' => [
        'absence_template' => 'Absence message',
        'lateness_template' => 'Lateness message',
    ],
    'body_updated' => 'Only this message was changed.',
    'body_not_updated' => 'This message can no longer be edited because it was sent or skipped.',
    'body_reset' => 'The message is back to the standard text.',
    'attributes_body' => 'message text',
    'settings_updated' => 'Notification settings saved.',
];
