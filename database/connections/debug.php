<?php

return [
    'driver' => 'mysql',
    'url' => env('DB_DEBUG_URL'),
    'host' => env('DB_DEBUG_HOST', '127.0.0.1'),
    'port' => env('DB_DEBUG_PORT', '3306'),
    'database' => env('DB_DEBUG_DATABASE', 'laravel'),
    'username' => env('DB_DEBUG_USERNAME', 'root'),
    'password' => env('DB_DEBUG_PASSWORD', ''),
    'unix_socket' => env('DB_DEBUG_SOCKET', ''),
    'charset' => env('DB_DEBUG_CHARSET', 'utf8mb4'),
    'collation' => env('DB_DEBUG_COLLATION', 'utf8mb4_unicode_ci'),
    'prefix' => '',
    'prefix_indexes' => true,
    'strict' => true,
    'engine' => null,
    'options' => extension_loaded('pdo_mysql') ? array_filter([
        PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
    ]) : [],
];
