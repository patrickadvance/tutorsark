<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Create the PostgreSQL schemas used by the custom connections in
     * database/connections (debug, queue, passport), so they can share one
     * database while keeping their tables separate. Runs before any other
     * migration because PostgreSQL does not create a schema on demand.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (glob(database_path('connections/*.php')) ?: [] as $path) {
            $connection = DB::connection(basename($path, '.php'));

            if ($connection->getDriverName() !== 'pgsql') {
                continue;
            }

            foreach ($connection->getSchemaBuilder()->getCurrentSchemaListing() as $schema) {
                $connection->statement('CREATE SCHEMA IF NOT EXISTS '.$connection->getQueryGrammar()->wrap($schema));
            }
        }
    }

    /**
     * The schemas are left in place on rollback: dropping them would destroy
     * tables owned by other migrations on those connections.
     */
    public function down(): void
    {
        //
    }
};
