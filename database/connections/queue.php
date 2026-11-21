<?php

return [
    'driver' => 'pgsql',
    'url' => env('DB_QUEUE_URL', env('DB_URL')),
    'host' => env('DB_QUEUE_HOST', env('DB_HOST', '127.0.0.1')),
    'port' => env('DB_QUEUE_PORT', env('DB_PORT', '5432')),
    'database' => env('DB_QUEUE_DATABASE', env('DB_DATABASE', 'laravel')),
    'username' => env('DB_QUEUE_USERNAME', env('DB_USERNAME', 'postgres')),
    'password' => env('DB_QUEUE_PASSWORD', env('DB_PASSWORD', '')),
    'charset' => env('DB_QUEUE_CHARSET', 'utf8'),
    'prefix' => '',
    'prefix_indexes' => true,
    'search_path' => env('DB_QUEUE_SCHEMA', 'queue'),
    'sslmode' => 'prefer',
];
