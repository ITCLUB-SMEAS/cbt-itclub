<?php

return [
    'mode' => env('LOCAL_SERVER_MODE', 'cloud'),
    'site_code' => env('LOCAL_SERVER_SITE_CODE', 'SCHOOL-LAN'),
    'snapshot_disk' => env('LOCAL_SERVER_SNAPSHOT_DISK', 'local'),
    'snapshot_path' => env('LOCAL_SERVER_SNAPSHOT_PATH', 'local-snapshots'),
    'include_student_passwords' => (bool) env('LOCAL_SERVER_INCLUDE_STUDENT_PASSWORDS', false),
];
