<?php

return [
    // The default texts that go to guardians: always Arabic (polite Egyptian dialect), whatever the app language.
    // The owner can replace them in the settings; {student}, {group}, {day}, {date} and {center} are filled in.
    'absence' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك بغياب {student} عن حصة {group} يوم {day} {date}.\nلو في ظرف ياريت تطمنونا.\n{center}",
    'lateness' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك بتأخر {student} عن ميعاد حصة {group} يوم {day} {date}.\nياريت نلتزم بالميعاد.\n{center}",

    'payment_reminder' => "السلام عليكم ورحمة الله،\nبنفكّر حضرتك بمصروفات {student} ({group})، المتبقي منها {amount} جنيه وميعاد السداد {due_date}.\nشاكرين لحضرتك تعاونكم.\n{center}",

    // Only that student's grade: no ranking and no comparison with other students.
    'grade' => "السلام عليكم ورحمة الله،\nنتيجة {student} في امتحان {exam} ({group}) بتاريخ {date}: {score} من {max}.\nربنا يوفقه.\n{center}",

    // A cancelled or postponed session. {student} is every child of the guardian in the group.
    'session_cancelled' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك إن حصة {group} يوم {day} {date} الساعة {time} اتلغت ({student}).\nشاكرين لحضرتك تفهمك.\n{center}",
    'session_postponed' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك إن حصة {group} يوم {day} {date} الساعة {time} اتأجلت ({student}).\nالميعاد الجديد: يوم {new_day} {new_date} الساعة {new_time}.\nشاكرين لحضرتك تفهمك.\n{center}",
    'session_restored' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك إن حصة {group} يوم {day} {date} الساعة {time} رجعت في ميعادها بعد ما كانت اتلغت ({student}).\nمستنيينكم.\n{center}",
    'session_added' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك إن فيه حصة إضافية لمجموعة {group} يوم {day} {date} الساعة {time} ({student}).\nمستنيينكم.\n{center}",

    // A whole group that stopped, or is back. {next_session} is the day, date and time of its first session.
    'group_stopped' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك إن مجموعة {group} اتوقفت من يوم {day} {date} ({student})، ومفيش حصص لحد ما نبلغ حضرتك.\nشاكرين لحضرتك تفهمك.\n{center}",
    'group_resumed' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك إن مجموعة {group} رجعت تاني ({student}).\nمواعيدها كل أسبوع:\n{schedule}\nأول حصة: {next_session}.\nمستنيينكم.\n{center}",
    'group_rescheduled' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك إن مواعيد مجموعة {group} اتغيرت ({student}).\nالمواعيد الجديدة كل أسبوع:\n{schedule}\nأول حصة بالمواعيد دي: {next_session}.\nشاكرين لحضرتك تفهمك.\n{center}",

    // The monthly report of one student: only that student's own figures, no ranking and no comparison.
    // {grades} is one line per exam; {present}, {late} and {absent} count the sessions of the month.
    'monthly_report' => "السلام عليكم ورحمة الله،\nتقرير {student} عن شهر {month}:\nالحضور: {present} حصة حضور، {late} تأخير، {absent} غياب.\nالمدفوع في الشهر: {paid} جنيه، والمتبقي: {balance} جنيه.\nالدرجات:\n{grades}\nشاكرين لحضرتك.\n{center}",

    'prepared' => '{0} مفيش رسائل جديدة للتجهيز.|{1} تم تجهيز رسالة واحدة.|[2,*] تم تجهيز :count رسائل.',
    'not_updated' => 'مينفعش تتغير حالة الرسالة دي.',
    'opted_out' => 'ولي الأمر ده طلب إيقاف الرسائل، فالرسالة موقوفة ومش هتتبعت.',
    'unknown_placeholder' => 'النص فيه متغيرات مش معروفة: :names. استخدم المتغيرات اللي في القايمة بس.',
    'placeholders' => [
        'student' => 'اسم الطالب',
        'group' => 'اسم المجموعة',
        'day' => 'اليوم',
        'date' => 'التاريخ',
        'center' => 'اسم المركز',
        'amount' => 'المبلغ المتبقي',
        'due_date' => 'ميعاد السداد',
        'time' => 'الساعة',
        'new_day' => 'اليوم الجديد',
        'new_date' => 'التاريخ الجديد',
        'new_time' => 'الساعة الجديدة',
        'schedule' => 'المواعيد الأسبوعية',
        'next_session' => 'أول حصة',
    ],
    'attributes' => [
        'search' => 'البحث',
        'month' => 'الشهر',
        'group' => 'المجموعة',
        'from' => 'تاريخ البداية',
        'to' => 'تاريخ النهاية',
        'absence_template' => 'نص رسالة الغياب',
        'lateness_template' => 'نص رسالة التأخير',
        'payment_reminder_template' => 'نص رسالة تذكير الدفع',
        'reminder_before_days' => 'عدد الأيام قبل الميعاد',
        'reminder_after_days' => 'عدد الأيام بعد الميعاد',
    ],
    'body_updated' => 'تم تعديل نص الرسالة دي بس.',
    'body_not_updated' => 'مينفعش تعدلي نص الرسالة دي لأنها اتبعتت أو موقوفة.',
    'body_reset' => 'رجعت الرسالة للنص العادي.',
    'attributes_body' => 'نص الرسالة',
    'settings_updated' => 'تم حفظ إعدادات الإشعارات.',
];
