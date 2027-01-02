<?php

return [
    'organization_type' => [
        'center' => 'مركز',
        'school' => 'مدرسة',
    ],
    'user_role' => [
        'owner' => 'المالك',
        'assistant' => 'مساعد',
        'super_admin' => 'مدير المنصة',
    ],
    'admin_notification_type' => [
        'trial_started' => 'تجربة جديدة',
        'trial_ended' => 'انتهاء تجربة',
        'deletion_warning' => 'تنبيه قبل المسح',
        'center_deleted' => 'مسح مركز',
    ],
    'subscription_status' => [
        'trial' => 'تجربة',
        'active' => 'مفعّل',
        'expired' => 'منتهي',
        'cancelled' => 'ملغي',
    ],
    'group_status' => [
        'active' => 'نشطة',
        'inactive' => 'موقوفة',
    ],
    'student_status' => [
        'active' => 'نشط',
        'inactive' => 'غير نشط',
    ],
    'attendance_status' => [
        'present' => 'حاضر',
        'absent' => 'غايب',
        'late' => 'متأخر',
    ],
    'session_status' => [
        'scheduled' => 'مجدولة',
        'held' => 'تمت',
        'cancelled' => 'ملغاة',
        'moved' => 'مؤجلة',
    ],
    'message_type' => [
        'absence' => 'غياب',
        'lateness' => 'تأخير',
        'payment_reminder' => 'تذكير بالدفع',
        'lesson_content' => 'محتوى الحصة',
        'grade' => 'درجة',
        'session_change' => 'تغيير حصة',
        'group_change' => 'إيقاف أو رجوع مجموعة',
        'monthly_report' => 'تقرير شهري',
    ],
    'discount_status' => [
        'running' => 'شغّال',
        'upcoming' => 'لسه مابدأش',
        'ended' => 'خلص',
        'stopped' => 'متوقف',
    ],
    'change_news' => [
        'session_cancelled' => 'رسالة إلغاء حصة',
        'session_postponed' => 'رسالة تأجيل حصة',
        'session_restored' => 'رسالة رجوع حصة ملغية',
        'session_added' => 'رسالة حصة إضافية',
        'group_stopped' => 'رسالة إيقاف مجموعة',
        'group_resumed' => 'رسالة رجوع مجموعة',
        'group_rescheduled' => 'رسالة تغيير مواعيد مجموعة',
    ],
    'message_status' => [
        'prepared' => 'جاهزة',
        'opened' => 'اتفتح واتساب',
        'sent_marked' => 'تم الإرسال',
        'failed' => 'فشلت',
        'skipped' => 'موقوفة',
    ],
    'fee_type' => [
        'monthly' => 'شهري',
        'per_session' => 'بالحصة',
    ],
    'session_source' => [
        'scheduled' => 'من الجدول',
        'extra' => 'إضافية',
        'makeup' => 'تعويضية',
    ],
    'charge_kind' => [
        'monthly' => 'شهري',
        'session' => 'حصة',
    ],
    'payment_method' => [
        'cash' => 'نقدي',
        'bank_transfer' => 'تحويل بنكي',
        'e_wallet' => 'محفظة إلكترونية',
    ],
    'weekday' => [
        0 => 'الأحد',
        1 => 'الاثنين',
        2 => 'الثلاثاء',
        3 => 'الأربعاء',
        4 => 'الخميس',
        5 => 'الجمعة',
        6 => 'السبت',
    ],
];
