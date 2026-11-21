<?php

use App\Console\Commands\MigrateFreshAll;

it('only targets the default connection and the custom connections', function () {
    $originalDefault = config('database.default');

    config([
        'database.default' => 'pgsql',
        'database.connections.pgsql.database' => 'tutorsark',
        'database.connections.mysql.database' => 'tutorsark',
        'database.connections.debug.database' => 'tutorsark_debug',
        'database.connections.queue.database' => 'tutorsark_queue',
        'database.connections.passport.database' => 'tutorsark_passport',
    ]);

    $connections = app(MigrateFreshAll::class)->getDatabaseConnections();

    config(['database.default' => $originalDefault]);

    expect($connections)
        ->toEqualCanonicalizing(['pgsql', 'debug', 'passport', 'queue'])
        ->not->toContain('mysql')
        ->not->toContain('sqlite');
});

it('includes connections that packages store their tables on', function () {
    $originalDefault = config('database.default');

    config([
        'database.default' => 'pgsql',
        'database.connections.pgsql.database' => 'tutorsark',
        'database.connections.mysql.database' => 'tutorsark',
        'telescope.storage.database.connection' => 'mysql',
    ]);

    $connections = app(MigrateFreshAll::class)->getDatabaseConnections();

    config(['database.default' => $originalDefault]);

    expect($connections)->toContain('pgsql', 'mysql');
});

it('skips connections without a database or using an in-memory database', function () {
    $originalDefault = config('database.default');

    config([
        'database.default' => 'pgsql',
        'database.connections.pgsql.database' => '',
        'database.connections.debug.database' => ':memory:',
        'database.connections.queue.database' => 'tutorsark_queue',
        'database.connections.passport.database' => 'tutorsark_passport',
    ]);

    $connections = app(MigrateFreshAll::class)->getDatabaseConnections();

    config(['database.default' => $originalDefault]);

    expect($connections)->toEqualCanonicalizing(['passport', 'queue']);
});
