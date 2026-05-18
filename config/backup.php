<?php

return [
    'database' => [
        'enabled' => (bool) env('DB_BACKUP_ENABLED', true),
        'retention_days' => (int) env('DB_BACKUP_RETENTION_DAYS', 14),
    ],
];
