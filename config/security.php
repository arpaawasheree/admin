<?php

return [
    'csp_enforce' => (bool) env('CSP_ENFORCE', false),

    'hsts' => [
        'enabled' => (bool) env('HSTS_ENABLED', env('APP_ENV', 'production') === 'production'),
        'max_age' => 31_536_000,
    ],

    'dashboard_requests_per_minute' => (int) env('DASHBOARD_REQUESTS_PER_MINUTE', 120),
];
