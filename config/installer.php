<?php

declare(strict_types=1);

return [
    'enabled' => filter_var(env('APP_INSTALL_ENABLED', false), FILTER_VALIDATE_BOOL),
    'token' => (string) env('APP_INSTALL_TOKEN', ''),
    'demo_mode' => filter_var(env('APP_DEMO_MODE', false), FILTER_VALIDATE_BOOL),
    'lock_path' => storage_path('app/private/installed.lock'),
    'min_php_version' => '8.3.0',
];
