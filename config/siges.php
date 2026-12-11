<?php

/*
|--------------------------------------------------------------------------
| SIGES platform configuration
|--------------------------------------------------------------------------
| Permission catalogue and the default role templates provisioned for each
| new school. Schools can then edit their own roles from the UI.
*/

return [

    'locales' => ['en' => 'English', 'fr' => 'Français'],

    'permissions' => [
        'administration' => ['settings.manage', 'users.manage', 'roles.manage', 'audit.view'],
        'academic' => ['academic.manage'],
        'students' => ['students.view', 'students.create', 'students.edit', 'students.delete', 'students.promote', 'students.import'],
        'staff' => ['staff.view', 'staff.manage'],
        'timetable' => ['timetable.view', 'timetable.manage'],
        'assessment' => ['assessments.configure', 'assessments.manage', 'grades.view', 'grades.enter', 'grades.validate', 'grades.publish'],
        'exams' => ['exams.manage', 'exams.supervise', 'exams.documents', 'exams.view_own'],
        'attendance' => ['attendance.take', 'attendance.view'],
        'report_cards' => ['reportcards.view', 'reportcards.generate', 'reportcards.validate', 'reportcards.approve', 'reportcards.publish'],
        'finance' => ['finance.view', 'finance.configure', 'payments.manage', 'payments.cancel', 'finance.reports'],
        'services' => ['documents.manage', 'announcements.manage', 'translations.manage'],
        'portal' => ['portal.view'],
    ],

    /*
    | Modules: each permission group above is a module that the platform can
    | enable or disable per school (schools.settings.disabled_modules).
    |  - core:     always enabled, cannot be switched off;
    |  - requires: modules that must be enabled for this one to work. Enabling a
    |              module enables its requirements; disabling one disables the
    |              modules that depend on it.
    | A permission of a disabled module is refused to everyone (Super Administrator
    | included) but stays attached to the roles, so re-enabling restores it.
    */
    'modules' => [
        'administration' => ['core' => true],
        'academic' => ['core' => true],
        'students' => ['requires' => ['academic']],
        'staff' => ['requires' => ['academic']],
        'timetable' => ['requires' => ['academic', 'staff']],
        'assessment' => ['requires' => ['academic', 'students']],
        'exams' => ['requires' => ['academic', 'students']],
        'attendance' => ['requires' => ['academic', 'students']],
        'report_cards' => ['requires' => ['assessment']],
        'finance' => ['requires' => ['students']],
        'services' => [],
        'portal' => ['requires' => ['students']],
    ],

    // Role templates: key => [name, permissions ('*' = all except portal)]
    'roles' => [
        // The promoter runs his own school: every school permission (the super administrator grants them).
        'promoter' => ['Promoter', ['*']],
        'academic_director' => ['Academic Director', [
            'academic.manage', 'students.view', 'students.edit', 'students.promote', 'staff.view',
            'timetable.view', 'timetable.manage', 'assessments.configure', 'assessments.manage',
            'grades.view', 'grades.enter', 'grades.validate', 'grades.publish',
            'exams.manage', 'exams.supervise', 'exams.documents', 'attendance.take', 'attendance.view',
            'reportcards.view', 'reportcards.generate', 'reportcards.validate', 'reportcards.approve', 'reportcards.publish',
            'announcements.manage', 'translations.manage', 'documents.manage',
        ]],
        'secretary' => ['Secretary', [
            'students.view', 'students.create', 'students.edit', 'students.import', 'staff.view',
            'timetable.view', 'attendance.take', 'attendance.view', 'reportcards.view',
            'exams.documents', 'documents.manage', 'announcements.manage',
        ]],
        'accountant' => ['Accountant', [
            'students.view', 'finance.view', 'finance.configure', 'payments.manage', 'payments.cancel', 'finance.reports',
        ]],
        'teacher' => ['Teacher', [
            'students.view', 'timetable.view', 'assessments.manage', 'grades.view', 'grades.enter',
            'attendance.take', 'attendance.view',
        ]],
        'exam_supervisor' => ['Examination Supervisor', ['exams.supervise', 'exams.documents']],
        'student' => ['Student', ['portal.view', 'exams.view_own']],
        'parent' => ['Parent / Guardian', ['portal.view', 'exams.view_own']],
    ],

    // Defaults merged into schools.settings
    'school_defaults' => [
        'permanent_matricule_format' => '{CODE}-{INITIALS}{YY}-{RAND:4}', // e.g. GSS-LA26-4821
        'annual_matricule_format' => '{YEAR_NAME}-{SEQ:4}',
        'absence_rule' => 'exclude',      // exclude | zero  (unjustified absences)
        'pass_mark' => 10,                // on the school grading scale
        'ranking' => 'competition',       // competition (1,2,2,4) | dense (1,2,2,3)
        'average_decimals' => 2,
        'receipt_prefix' => 'RCT',
        'invoice_prefix' => 'INV',

        // Higher education (LMD / ECTS): teaching units with credits
        'credit_system' => false,             // enabled automatically for universities
        'ue_compensation' => true,            // a failed UE is acquired when the period average passes
        'progression_credits_percent' => 100, // share of the year's credits needed to progress

        // Notification channels (in-app notifications are always on)
        'notify_mail' => true,
        'notify_sms' => false,

        // Background documents are deleted after this many days
        'export_retention_days' => 7,
    ],

    // Machine translation driver: null | libretranslate
    'translation' => [
        'driver' => env('SIGES_TRANSLATION_DRIVER', 'null'),
        'libretranslate_url' => env('LIBRETRANSLATE_URL', 'https://libretranslate.com'),
        'libretranslate_key' => env('LIBRETRANSLATE_KEY'),
    ],

    // SMS gateway: log (writes to the log, default) | twilio | http (generic JSON webhook)
    'sms' => [
        'driver' => env('SIGES_SMS_DRIVER', 'log'),
        'sender' => env('SIGES_SMS_SENDER', 'SIGES'),
        'twilio_sid' => env('TWILIO_SID'),
        'twilio_token' => env('TWILIO_TOKEN'),
        'twilio_from' => env('TWILIO_FROM'),
        'http_url' => env('SIGES_SMS_HTTP_URL'),
        'http_token' => env('SIGES_SMS_HTTP_TOKEN'),
    ],

    // Delivery attempts before a notification is marked as failed
    'delivery_attempts' => 3,

    // PostgreSQL row-level security: the application switches to this role so
    // that the database itself refuses rows of another school.
    'rls' => [
        'enabled' => env('SIGES_RLS', true),
        'role' => env('SIGES_RLS_ROLE', 'siges_app'),
    ],
];
