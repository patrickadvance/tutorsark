<?php

/**
 * Load a custom connection file with the given environment overrides applied.
 * A null value removes the variable so the file's fallback is used.
 *
 * @param  array<string, string|null>  $overrides
 * @return array<string, mixed>
 */
function loadConnectionWithEnv(string $connection, array $overrides): array
{
    $original = [];

    foreach ($overrides as $key => $value) {
        $original[$key] = [$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)];

        if ($value === null) {
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
        } else {
            $_ENV[$key] = $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }
    }

    try {
        return require database_path("connections/{$connection}.php");
    } finally {
        foreach ($original as $key => [$env, $server, $putenv]) {
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);

            if ($env !== null) {
                $_ENV[$key] = $env;
            }

            if ($server !== null) {
                $_SERVER[$key] = $server;
            }

            if ($putenv !== false) {
                putenv("{$key}={$putenv}");
            }
        }
    }
}

it('gives each custom connection its own schema separate from the default connection', function () {
    $schemas = collect(['debug', 'queue', 'passport'])
        ->mapWithKeys(fn (string $connection): array => [
            $connection => config("database.connections.{$connection}.search_path"),
        ]);

    expect($schemas->all())->each->not->toBeEmpty()->not->toBe('public')
        ->and($schemas->unique())->toHaveCount(3);
});

it('reads the connection schema from the environment', function () {
    $connection = loadConnectionWithEnv('queue', ['DB_QUEUE_SCHEMA' => 'custom_queue']);

    expect($connection['search_path'])->toBe('custom_queue');
});

it('defaults the schema to the connection name', function () {
    $connection = loadConnectionWithEnv('queue', ['DB_QUEUE_SCHEMA' => null]);

    expect($connection['search_path'])->toBe('queue');
});

it('falls back to the main database settings when its own are not set', function () {
    $connection = loadConnectionWithEnv('debug', [
        'DB_DEBUG_DATABASE' => null,
        'DB_DEBUG_USERNAME' => null,
        'DB_DATABASE' => 'shared_database',
        'DB_USERNAME' => 'shared_user',
    ]);

    expect($connection['database'])->toBe('shared_database')
        ->and($connection['username'])->toBe('shared_user');
});
