<?php

return [
    // The texts that go to guardians are always the Arabic ones (lang/ar/messages.php).
    'payment_reminder' => "A reminder: {amount} EGP is still due for {student} ({group}), by {due_date}.\n{center}",
    'absence' => "{student} was absent from {group} on {day} {date}.\n{center}",
    'lateness' => "{student} was late to {group} on {day} {date}.\n{center}",

    'grade' => "{student} scored {score} out of {max} in the {exam} exam ({group}) on {date}.\n{center}",

    'session_cancelled' => "The {group} session on {day} {date} at {time} is cancelled ({student}).\n{center}",
    'session_postponed' => "The {group} session on {day} {date} at {time} is postponed ({student}).\nNew time: {new_day} {new_date} at {new_time}.\n{center}",
    'session_restored' => "The {group} session on {day} {date} at {time} is back on after it was cancelled ({student}).\n{center}",
    'session_added' => "There is an extra {group} session on {day} {date} at {time} ({student}).\n{center}",
    'group_stopped' => "The {group} group stopped from {day} {date} ({student}). There are no sessions until further notice.\n{center}",
    'group_resumed' => "The {group} group is back ({student}).\n{schedule}\nFirst session: {next_session}.\n{center}",
    'group_rescheduled' => "The weekly times of {group} changed ({student}).\n{schedule}\nFirst session: {next_session}.\n{center}",

    'monthly_report' => "Report of {student} for {month}:\nSessions: {present} present, {late} late, {absent} absent.\nPaid this month: {paid} EGP, still owed: {balance} EGP.\nGrades:\n{grades}\n{center}",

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
        'amount' => 'Amount left',
        'due_date' => 'Due date',
        'time' => 'Time',
        'new_day' => 'New day',
        'new_date' => 'New date',
        'new_time' => 'New time',
        'schedule' => 'Weekly times',
        'next_session' => 'Next session',
    ],
    'attributes' => [
        'search' => 'search',
        'month' => 'month',
        'group' => 'group',
        'from' => 'from date',
        'to' => 'to date',
        'absence_template' => 'Absence message',
        'lateness_template' => 'Lateness message',
        'payment_reminder_template' => 'Payment reminder message',
        'reminder_before_days' => 'days before the due date',
        'reminder_after_days' => 'days after the due date',
    ],
    'body_updated' => 'Only this message was changed.',
    'body_not_updated' => 'This message can no longer be edited because it was sent or skipped.',
    'body_reset' => 'The message is back to the standard text.',
    'attributes_body' => 'message text',
    'settings_updated' => 'Notification settings saved.',
];
