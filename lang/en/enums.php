<?php

return [
    'organization_type' => [
        'center' => 'Center',
        'school' => 'Tutor / School',
    ],
    'user_role' => [
        'owner' => 'Owner',
        'assistant' => 'Assistant',
        'super_admin' => 'Platform admin',
    ],
    'admin_notification_type' => [
        'trial_started' => 'New trial',
        'trial_ended' => 'Trial ended',
        'deletion_warning' => 'Deletion warning',
        'center_deleted' => 'Center deleted',
    ],
    'subscription_status' => [
        'trial' => 'Trial',
        'active' => 'Active',
        'expired' => 'Expired',
        'cancelled' => 'Cancelled',
    ],
    'group_status' => [
        'active' => 'Active',
        'inactive' => 'Stopped',
    ],
    'student_status' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ],
    'attendance_status' => [
        'present' => 'Present',
        'absent' => 'Absent',
        'late' => 'Late',
    ],
    'session_status' => [
        'scheduled' => 'Scheduled',
        'held' => 'Held',
        'cancelled' => 'Cancelled',
        'moved' => 'Moved',
    ],
    'message_type' => [
        'absence' => 'Absence',
        'lateness' => 'Lateness',
        'payment_reminder' => 'Payment reminder',
        'lesson_content' => 'Lesson content',
        'grade' => 'Grade',
        'session_change' => 'Session change',
        'group_change' => 'Group stopped or back',
        'monthly_report' => 'Monthly report',
    ],
    'discount_status' => [
        'running' => 'Running',
        'upcoming' => 'Upcoming',
        'ended' => 'Ended',
        'stopped' => 'Stopped',
    ],
    'change_news' => [
        'session_cancelled' => 'Session cancelled message',
        'session_postponed' => 'Session postponed message',
        'session_restored' => 'Session back message',
        'session_added' => 'Extra session message',
        'group_stopped' => 'Group stopped message',
        'group_resumed' => 'Group back message',
        'group_rescheduled' => 'Group new times message',
    ],
    'message_status' => [
        'prepared' => 'Prepared',
        'opened' => 'WhatsApp opened',
        'sent_marked' => 'Sent',
        'failed' => 'Failed',
        'skipped' => 'Skipped',
    ],
    'fee_type' => [
        'monthly' => 'Monthly',
        'per_session' => 'Per session',
    ],
    'session_source' => [
        'scheduled' => 'Scheduled',
        'extra' => 'Extra',
        'makeup' => 'Makeup',
    ],
    'charge_kind' => [
        'monthly' => 'Monthly',
        'session' => 'Session',
    ],
    'payment_method' => [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
        'e_wallet' => 'E-wallet',
    ],
    'weekday' => [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ],
];
