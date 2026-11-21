<?php

return [
    'driver' => 'pgsql',
    'url' => env('DB_DEBUG_URL', env('DB_URL')),
    'host' => env('DB_DEBUG_HOST', env('DB_HOST', '127.0.0.1')),
    'port' => env('DB_DEBUG_PORT', env('DB_PORT', '5432')),
    'database' => env('DB_DEBUG_DATABASE', env('DB_DATABASE', 'laravel')),
    'username' => env('DB_DEBUG_USERNAME', env('DB_USERNAME', 'postgres')),
    'password' => env('DB_DEBUG_PASSWORD', env('DB_PASSWORD', '')),
    'charset' => env('DB_DEBUG_CHARSET', 'utf8'),
    'prefix' => '',
    'prefix_indexes' => true,
    'search_path' => env('DB_DEBUG_SCHEMA', 'debug'),
    'sslmode' => 'prefer',
];
