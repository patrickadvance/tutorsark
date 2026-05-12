<?php

return [
    'driver' => 'mysql',
    'url' => env('DB_QUEUE_URL'),
    'host' => env('DB_QUEUE_HOST', '127.0.0.1'),
    'port' => env('DB_QUEUE_PORT', '3306'),
    'database' => env('DB_QUEUE_DATABASE', 'laravel'),
    'username' => env('DB_QUEUE_USERNAME', 'root'),
    'password' => env('DB_QUEUE_PASSWORD', ''),
    'unix_socket' => env('DB_QUEUE_SOCKET', ''),
    'charset' => env('DB_QUEUE_CHARSET', 'utf8mb4'),
    'collation' => env('DB_QUEUE_COLLATION', 'utf8mb4_unicode_ci'),
    'prefix' => '',
    'prefix_indexes' => true,
    'strict' => true,
    'engine' => null,
    'options' => extension_loaded('pdo_mysql') ? array_filter([
        Pdo\Mysql::ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
    ]) : [],
];
