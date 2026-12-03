<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Administrator
    |--------------------------------------------------------------------------
    |
    | Account created by the database seeder. Change the password after the
    | first login. The password is never stored in the source code.
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrador'),
        'email' => env('ADMIN_EMAIL', 'admin@ucss.edu.pe'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo Data
    |--------------------------------------------------------------------------
    |
    | Password for the demo reviewer and coordinator accounts created by
    | DemoDataSeeder. The demo teachers get aliases of the mailbox below
    | (name+alias@domain) so that their reports never reach real people;
    | when empty, the first configured sending account is used.
    |
    */

    'demo_password' => env('DEMO_PASSWORD', 'Revisor2026!'),

    'demo_teacher_mailbox' => env('DEMO_TEACHER_MAILBOX'),

    /*
    |--------------------------------------------------------------------------
    | Moodle
    |--------------------------------------------------------------------------
    |
    | Web services (REST) of the institutional Moodle. The token belongs to a
    | service user with read access to the courses and must never be committed.
    | Failed requests are retried up to "attempts" times before giving up.
    |
    */

    'moodle' => [
        'url' => rtrim((string) env('MOODLE_URL', 'https://auladigital.ucss.edu.pe'), '/'),
        'token' => env('MOODLE_TOKEN'),
        'timeout' => (int) env('MOODLE_TIMEOUT', 20),
        'attempts' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Uploads
    |--------------------------------------------------------------------------
    |
    | Maximum size in kilobytes and allowed extensions for syllabi and
    | evidence files. Files are stored on the private "local" disk.
    |
    */

    'uploads' => [
        'max_kilobytes' => (int) env('UPLOAD_MAX_KB', 20480),
        'syllabus_mimes' => ['pdf', 'doc', 'docx'],
        'evidence_mimes' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'webp', 'zip'],
    ],

];
