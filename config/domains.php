<?php

return [
    'base' => env('APP_BASE_DOMAIN', 'crm.local'),
    'admin' => env('ADMIN_DOMAIN', 'admin.'.env('APP_BASE_DOMAIN', 'crm.local')),
    'api' => env('API_DOMAIN', 'api.'.env('APP_BASE_DOMAIN', 'crm.local')),

    'reserved_subdomains' => [
        'admin',
        'api',
        'www',
        'mail',
        'pma',
        'app',
        'static',
        'assets',
        'cdn',
        'status',
    ],
];
