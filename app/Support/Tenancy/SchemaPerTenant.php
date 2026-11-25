<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Schema-per-tenant isolation: the comparator for experiment E5.
 *
 * Each school owns the PostgreSQL schema "{prefix}{school id}" holding a copy of every table
 * Row-Level Security protects in the shared-schema model (RowLevelSecurity::tenantTables()),
 * plus the tables that reference them (see tenantTables()).
 * While tenancy is initialised the session's search_path is "{school schema}, public": tenant
 * tables resolve to the school's copies, every other table (users, roles, sessions, cache, ...)
 * to the shared public schema. Application code is unchanged; only the search_path differs.
 *
 * Copies keep the public table's columns, defaults (so ids come from the shared sequences and
 * stay unique across schools), indexes and check constraints. Foreign keys are recreated so they
 * reference the school's own copies of tenant tables and the shared public tables otherwise.
 * Shared catalog rows (school_id NULL, e.g. system subjects) are copied into every new schema.
 */
class SchemaPerTenant
{
    /**
     * Connections whose open session currently has a school schema on its search_path.
     * Static for the same reason as RowLevelSecurity: the session outlives a single request.
     *
     * @var array<string, true>
     */
    private static array $sessionsInTenantContext = [];

    public function __construct(
        private RowLevelSecurity $rowLevelSecurity,
        private ?string $connectionName = null,
    ) {}

    public function connection(): Connection
    {
        return DB::connection($this->connectionName);
    }

    /**
     * Whether schema-per-tenant is the configured isolation strategy on a PostgreSQL connection.
     */
    public function isEnabled(): bool
    {
        return config('tenancy.isolation', 'rls') === 'schema'
            && $this->connection()->getDriverName() === 'pgsql';
    }

    public function schemaName(int|string $schoolId): string
    {
        return config('tenancy.schema_per_tenant.prefix', 'school_').$schoolId;
    }

    /**
     * The tables every school schema holds: the RLS-protected set of the shared-schema model
     * (tables carrying school_id) plus every table that references one of them through a foreign
     * key, transitively. The latter carry no school_id of their own (pivots such as
     * departmentables) but belong to a school through the row they reference, so they must live
     * next to it.
     *
     * @return array<string, array{nullable: bool, numeric: bool}>
     */
    public function tenantTables(): array
    {
        $tables = $this->rowLevelSecurity->tenantTables('public');

        $references = $this->connection()->select(
            "select distinct rel.relname as table_name, ref.relname as referenced
               from pg_constraint c
               join pg_class rel on rel.oid = c.conrelid
               join pg_namespace n on n.oid = rel.relnamespace
               join pg_class ref on ref.oid = c.confrelid
               join pg_namespace ref_ns on ref_ns.oid = ref.relnamespace
              where c.contype = 'f' and n.nspname = 'public' and ref_ns.nspname = 'public'"
        );

        do {
            $added = false;

            foreach ($references as $reference) {
                if (isset($tables[$reference->referenced]) && ! isset($tables[$reference->table_name])) {
                    $tables[$reference->table_name] = ['nullable' => false, 'numeric' => true];
                    $added = true;
                }
            }
        } while ($added);

        ksort($tables);

        return $tables;
    }

    public function exists(int|string $schoolId): bool
    {
        return $this->connection()->selectOne(
            'select 1 as found from pg_namespace where nspname = ?',
            [$this->schemaName($schoolId)],
        ) !== null;
    }

    /**
     * Create the school's schema with a copy of every tenant table. Idempotent.
     */
    public function provision(int|string $schoolId): void
    {
        $connection = $this->connection();
        $schema = $this->quote($this->schemaName($schoolId));
        $tables = $this->tenantTables();

        $connection->transaction(function () use ($connection, $schema, $schoolId, $tables): void {
            $connection->statement("CREATE SCHEMA IF NOT EXISTS {$schema}");

            foreach (array_keys($tables) as $table) {
                $quoted = $this->quote($table);
                $connection->statement("CREATE TABLE IF NOT EXISTS {$schema}.{$quoted} (LIKE public.{$quoted} INCLUDING ALL)");
            }

            // Catalog rows first, so the foreign keys added next validate against complete data.
            foreach ($tables as $table => $column) {
                if ($this->rowLevelSecurity->sharesCatalogRows($table, $column['nullable'])) {
                    $quoted = $this->quote($table);
                    $tenantColumn = $this->quote($this->rowLevelSecurity->column());
                    $connection->statement(
                        "INSERT INTO {$schema}.{$quoted} SELECT * FROM public.{$quoted} WHERE {$tenantColumn} IS NULL ON CONFLICT DO NOTHING"
                    );
                }
            }

            $this->copyForeignKeys($schoolId, array_keys($tables));
        });
    }

    /**
     * Remove the school's schema and everything in it.
     */
    public function drop(int|string $schoolId): void
    {
        $this->connection()->statement('DROP SCHEMA IF EXISTS '.$this->quote($this->schemaName($schoolId)).' CASCADE');
    }

    /**
     * Point the session at the school's schema (tenant tables) with public as the fallback.
     */
    public function enterTenantContext(int|string $schoolId): void
    {
        $connection = $this->connection();

        $connection->statement('SET search_path TO '.$this->quote($this->schemaName($schoolId)).', '.$this->centralSearchPath());

        self::$sessionsInTenantContext[$connection->getName()] = true;
    }

    /**
     * Return the session to the connection's configured (central) search_path.
     */
    public function leaveTenantContext(): void
    {
        $connection = $this->connection();

        $connection->statement('SET search_path TO '.$this->centralSearchPath());

        unset(self::$sessionsInTenantContext[$connection->getName()]);
    }

    /**
     * Whether the connection's open session still has a school schema on its search_path.
     * Answered from memory, so request-boundary checks cost no database round trip.
     */
    public function hasTenantContext(): bool
    {
        return isset(self::$sessionsInTenantContext[$this->connection()->getName()]);
    }

    /**
     * Record that the connection opened a new session, which starts on the configured search_path.
     */
    public function forgetSessionState(): void
    {
        unset(self::$sessionsInTenantContext[$this->connection()->getName()]);
    }

    public function currentSearchPath(): string
    {
        return (string) $this->connection()->selectOne("select current_setting('search_path') as path")->path;
    }

    /**
     * Recreate the foreign keys of the public tables on the school's copies. Definitions are read
     * with public as the only search_path entry (so they come back unqualified) and replayed with
     * the school schema first, so they bind to the school's copy of a tenant table when one exists.
     *
     * @param  list<string>  $tables
     */
    private function copyForeignKeys(int|string $schoolId, array $tables): void
    {
        $connection = $this->connection();
        $schemaName = $this->schemaName($schoolId);
        $previousPath = $this->currentSearchPath();

        try {
            $connection->statement('SET search_path TO public');

            $foreignKeys = $connection->select(
                "select c.conname as name, rel.relname as table_name, pg_get_constraintdef(c.oid) as definition
                   from pg_constraint c
                   join pg_class rel on rel.oid = c.conrelid
                   join pg_namespace n on n.oid = rel.relnamespace
                  where c.contype = 'f' and n.nspname = 'public' and rel.relname = any(?::text[])
                  order by rel.relname, c.conname",
                ['{'.implode(',', $tables).'}'],
            );

            $connection->statement('SET search_path TO '.$this->quote($schemaName).', public');

            foreach ($foreignKeys as $foreignKey) {
                $exists = $connection->selectOne(
                    'select 1 as found from pg_constraint c join pg_namespace n on n.oid = c.connamespace where n.nspname = ? and c.conname = ?',
                    [$schemaName, $foreignKey->name],
                );

                if ($exists === null) {
                    $connection->statement(sprintf(
                        'ALTER TABLE %s.%s ADD CONSTRAINT %s %s',
                        $this->quote($schemaName),
                        $this->quote($foreignKey->table_name),
                        $this->quote($foreignKey->name),
                        $foreignKey->definition,
                    ));
                }
            }
        } finally {
            $connection->select("select set_config('search_path', ?, false)", [$previousPath]);
        }
    }

    /**
     * The connection's configured search_path as a quoted SQL list (Laravel default: public).
     */
    private function centralSearchPath(): string
    {
        $configured = $this->connection()->getConfig('search_path') ?: 'public';
        $schemas = is_array($configured) ? $configured : explode(',', (string) $configured);

        return implode(', ', array_map(fn (string $schema): string => $this->quote(trim($schema, " \t\n\r\0\x0B'\"")), $schemas));
    }

    private function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
