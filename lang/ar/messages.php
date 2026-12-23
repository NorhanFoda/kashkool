<?php

return [
    // The default texts that go to guardians: always Arabic (polite Egyptian dialect), whatever the app language.
    // The owner can replace them in the settings; {student}, {group}, {day}, {date} and {center} are filled in.
    'absence' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك بغياب {student} عن حصة {group} يوم {day} {date}.\nلو في ظرف ياريت تطمنونا.\n{center}",
    'lateness' => "السلام عليكم ورحمة الله،\nبنبلغ حضرتك بتأخر {student} عن ميعاد حصة {group} يوم {day} {date}.\nياريت نلتزم بالميعاد.\n{center}",

    'prepared' => '{0} مفيش رسائل جديدة للتجهيز.|{1} تم تجهيز رسالة واحدة.|[2,*] تم تجهيز :count رسائل.',
    'not_updated' => 'مينفعش تتغير حالة الرسالة دي.',
    'opted_out' => 'ولي الأمر ده طلب إيقاف الرسائل، فالرسالة اتخطت ومش هتتبعت.',
    'unknown_placeholder' => 'النص فيه متغيرات مش معروفة: :names. استخدم المتغيرات اللي في القايمة بس.',
    'placeholders' => [
        'student' => 'اسم الطالب',
        'group' => 'اسم المجموعة',
        'day' => 'اليوم',
        'date' => 'التاريخ',
        'center' => 'اسم المركز',
    ],
    'attributes' => [
        'absence_template' => 'نص رسالة الغياب',
        'lateness_template' => 'نص رسالة التأخير',
    ],
    'body_updated' => 'تم تعديل نص الرسالة دي بس.',
    'body_not_updated' => 'مينفعش تعدلي نص الرسالة دي لأنها اتبعتت أو اتخطت.',
    'body_reset' => 'رجعت الرسالة للنص العادي.',
    'attributes_body' => 'نص الرسالة',
    'settings_updated' => 'تم حفظ إعدادات الإشعارات.',
];
