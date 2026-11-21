<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;

class MigrateFreshAll extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:fresh-all 
                            {--seed : Seed the database after migration}
                            {--force : Force the operation to run in production}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Drop all tables from all database connections and run migrations';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirmToProceed()) {
            return Command::FAILURE;
        }

        // Get all configured database connections
        $connections = $this->getDatabaseConnections();

        $this->info('Dropping all tables from all database connections...');
        $this->newLine();

        // Wipe each database connection
        foreach ($connections as $connection) {
            $this->comment("Wiping database connection: {$connection}");

            try {
                Artisan::call('db:wipe', [
                    '--database' => $connection,
                    '--force' => true,
                ]);

                $this->line("  ✓ Dropped all tables from '{$connection}' database");
            } catch (\Throwable $e) {
                $this->warn("  ✗ Skipped '{$connection}' - {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info('Running fresh migrations on default connection...');
        $this->newLine();

        // Run fresh migrations (only on default connection)
        $exitCode = Artisan::call('migrate:fresh', [
            '--force' => true,
            '--seed' => $this->option('seed'),
        ]);

        // Output migration results
        $this->line(Artisan::output());

        if ($exitCode === 0) {
            $this->newLine();
            $this->info('✓ All database connections have been reset successfully!');

            return Command::SUCCESS;
        }

        $this->error('Migration failed!');

        return Command::FAILURE;
    }

    /**
     * Get the database connections the application actually uses: the default
     * connection, the custom ones defined in database/connections, and any
     * connection a package is configured to store its tables on.
     *
     * Unused stock connections (sqlite, mysql, pgsql) are skipped: they all share
     * the DB_* env values, so wiping one would point the wrong driver at the
     * default server (e.g. a MySQL client at the PostgreSQL port, which hangs).
     *
     * @return array<int, string>
     */
    public function getDatabaseConnections(): array
    {
        $customConnections = array_map(
            fn (string $path): string => basename($path, '.php'),
            glob(database_path('connections/*.php')) ?: [],
        );

        $packageConnections = array_map(fn (string $key): mixed => Config::get($key), [
            'queue.connections.database.connection',
            'queue.batching.database',
            'queue.failed.database',
            'passport.connection',
            'pulse.storage.database.connection',
            'telescope.storage.database.connection',
            'webpush.database_connection',
        ]);

        $connections = array_unique(array_filter(
            [Config::get('database.default'), ...$customConnections, ...$packageConnections],
            fn (mixed $connection): bool => is_string($connection) && $connection !== '',
        ));

        // Filter out connections that don't have a database configured
        return array_values(array_filter($connections, function ($connection) {
            $config = Config::get("database.connections.{$connection}");

            // Skip if no database is configured or if it's sqlite :memory:
            if (empty($config['database']) || $config['database'] === ':memory:') {
                return false;
            }

            // Skip sqlite connections whose database value is not a valid .sqlite
            // file path. This prevents creating a stray empty file when DB_DATABASE
            // is set to a MySQL database name (e.g. "tutorsark") rather than a path.
            if (($config['driver'] ?? '') === 'sqlite' && ! str_ends_with($config['database'], '.sqlite')) {
                return false;
            }

            return true;
        }));
    }

    /**
     * Confirm before proceeding with the operation.
     */
    protected function confirmToProceed(): bool
    {
        if ($this->getLaravel()->environment('production')) {
            $this->error('Application is in production!');

            return $this->confirm(
                'Do you really wish to drop all tables from all databases?',
                false
            );
        }

        return true;
    }
}
