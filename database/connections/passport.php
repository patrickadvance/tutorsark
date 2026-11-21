<?php

return [
    'driver' => 'pgsql',
    'url' => env('DB_PASSPORT_URL', env('DB_URL')),
    'host' => env('DB_PASSPORT_HOST', env('DB_HOST', '127.0.0.1')),
    'port' => env('DB_PASSPORT_PORT', env('DB_PORT', '5432')),
    'database' => env('DB_PASSPORT_DATABASE', env('DB_DATABASE', 'laravel')),
    'username' => env('DB_PASSPORT_USERNAME', env('DB_USERNAME', 'postgres')),
    'password' => env('DB_PASSPORT_PASSWORD', env('DB_PASSWORD', '')),
    'charset' => env('DB_PASSPORT_CHARSET', 'utf8'),
    'prefix' => '',
    'prefix_indexes' => true,
    'search_path' => env('DB_PASSPORT_SCHEMA', 'passport'),
    'sslmode' => 'prefer',
];
