<?php

return [
    'admin_two_factor_required' => (bool) env('ADMIN_TWO_FACTOR_REQUIRED', true),
    'headers_enabled' => (bool) env('SECURITY_HEADERS_ENABLED', true),
    'content_security_policy_enabled' => (bool) env('SECURITY_CSP_ENABLED', env('APP_ENV') !== 'local'),
];
