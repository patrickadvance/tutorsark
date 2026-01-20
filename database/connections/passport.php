<?php

return [
    'driver' => 'mysql',
    'url' => env('DB_PASSPORT_URL'),
    'host' => env('DB_PASSPORT_HOST', '127.0.0.1'),
    'port' => env('DB_PASSPORT_PORT', '3306'),
    'database' => env('DB_PASSPORT_DATABASE', 'laravel'),
    'username' => env('DB_PASSPORT_USERNAME', 'root'),
    'password' => env('DB_PASSPORT_PASSWORD', ''),
    'unix_socket' => env('DB_PASSPORT_SOCKET', ''),
    'charset' => env('DB_PASSPORT_CHARSET', 'utf8mb4'),
    'collation' => env('DB_PASSPORT_COLLATION', 'utf8mb4_unicode_ci'),
    'prefix' => '',
    'prefix_indexes' => true,
    'strict' => true,
    'engine' => null,
    'options' => extension_loaded('pdo_mysql') ? array_filter([
        PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
    ]) : [],
];
