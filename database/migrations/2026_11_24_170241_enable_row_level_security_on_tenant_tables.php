<?php

use App\Support\Tenancy\RowLevelSecurity;
use Illuminate\Database\Migrations\Migration;

/**
 * Database-level tenant isolation (PostgreSQL Row-Level Security).
 *
 * Provisions the restricted runtime role, grants it DML privileges and installs a
 * tenant_isolation policy on every table with a school_id column. Later migrations are
 * covered automatically by the MigrationsEnded listener in TenancyServiceProvider.
 * No-op on non-PostgreSQL connections (e.g. the SQLite test database).
 */
return new class extends Migration
{
    public function up(): void
    {
        $rowLevelSecurity = app(RowLevelSecurity::class);

        if ($rowLevelSecurity->isSupported()) {
            $rowLevelSecurity->sync();
        }
    }

    public function down(): void
    {
        $rowLevelSecurity = app(RowLevelSecurity::class);

        if ($rowLevelSecurity->isSupported()) {
            $rowLevelSecurity->teardown();
        }
    }
};
