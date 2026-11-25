<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * PostgreSQL Row-Level Security (RLS) for the shared-schema tenancy model.
 *
 * Responsibilities:
 *  - provision the restricted runtime role and its table privileges;
 *  - create one `tenant_isolation` policy per tenant table (idempotent sync);
 *  - set / clear the trusted tenant context on a database session.
 *
 * The policy predicate reads the tenant from a session GUC. An unset or empty value
 * casts to NULL, so a session without tenant context sees no tenant rows (fail closed).
 */
class RowLevelSecurity
{
    /**
     * Connections whose open database session currently carries a tenant context.
     *
     * Static on purpose: database connections outlive a single request on long-lived
     * workers (Octane), so this flag lives exactly as long as the session it describes.
     *
     * @var array<string, true>
     */
    private static array $sessionsInTenantContext = [];

    public function __construct(private ?string $connectionName = null) {}

    public function connection(): Connection
    {
        return DB::connection($this->connectionName);
    }

    /**
     * Whether RLS is the configured isolation strategy, is enabled and the connection is PostgreSQL.
     */
    public function isSupported(): bool
    {
        return config('tenancy.isolation', 'rls') === 'rls'
            && (bool) config('tenancy.row_level_security.enabled')
            && $this->connection()->getDriverName() === 'pgsql';
    }

    public function role(): string
    {
        return (string) config('tenancy.row_level_security.role');
    }

    public function setting(): string
    {
        return (string) config('tenancy.row_level_security.setting');
    }

    public function column(): string
    {
        return (string) config('tenancy.row_level_security.column');
    }

    public function policyName(): string
    {
        return (string) config('tenancy.row_level_security.policy');
    }

    /**
     * SQL expression resolving the current tenant id from the session (NULL when unset).
     *
     * Integer tenant columns compare against a bigint cast (index friendly; a forged
     * non-numeric value raises an error instead of matching). Other column types compare as text.
     */
    public function tenantExpression(bool $numericColumn = true): string
    {
        return sprintf("NULLIF(current_setting('%s', true), '')%s", $this->setting(), $numericColumn ? '::bigint' : '');
    }

    /**
     * Base tables carrying the tenant column, minus configured exclusions.
     *
     * Also the table set the schema-per-tenant comparator copies into every school schema.
     *
     * @param  string|null  $schema  the schema to inspect (default: the session's current schema)
     * @return array<string, array{nullable: bool, numeric: bool}>
     */
    public function tenantTables(?string $schema = null): array
    {
        $rows = $this->connection()->select(
            'select c.table_name, c.is_nullable, c.data_type
               from information_schema.columns c
               join information_schema.tables t
                 on t.table_schema = c.table_schema and t.table_name = c.table_name
              where c.table_schema = coalesce(?, current_schema())
                and c.column_name = ?
                and t.table_type = ?
              order by c.table_name',
            [$schema, $this->column(), 'BASE TABLE'],
        );

        $excluded = (array) config('tenancy.row_level_security.excluded_tables', []);

        $tables = [];

        foreach ($rows as $row) {
            if (! in_array($row->table_name, $excluded, true)) {
                $tables[$row->table_name] = [
                    'nullable' => $row->is_nullable === 'YES',
                    'numeric' => in_array($row->data_type, ['bigint', 'integer', 'smallint'], true),
                ];
            }
        }

        return $tables;
    }

    public function roleExists(): bool
    {
        return $this->connection()->selectOne('select 1 as found from pg_roles where rolname = ?', [$this->role()]) !== null;
    }

    /**
     * Create the restricted runtime role (if missing) and let the current login role assume it.
     */
    public function provisionRole(): void
    {
        $role = $this->quote($this->role());
        $literal = $this->connection()->getPdo()->quote($this->role());

        $this->connection()->statement(<<<SQL
            DO \$\$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = {$literal}) THEN
                    CREATE ROLE {$role} NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT NOBYPASSRLS;
                END IF;
            END
            \$\$;
            SQL);

        // The login role must be a member to `SET ROLE`; membership does not grant RLS bypass.
        $this->connection()->statement("GRANT {$role} TO CURRENT_USER");
    }

    /**
     * Grant DML on every table/sequence in the schema (current and future) to the runtime role.
     */
    public function grantPrivileges(): void
    {
        $role = $this->quote($this->role());
        $connection = $this->connection();

        $connection->statement("GRANT USAGE ON SCHEMA public TO {$role}");
        $connection->statement("GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO {$role}");
        $connection->statement("GRANT USAGE, SELECT, UPDATE ON ALL SEQUENCES IN SCHEMA public TO {$role}");
        $connection->statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO {$role}");
        $connection->statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO {$role}");

        foreach ((array) config('tenancy.row_level_security.append_only_tables', []) as $table) {
            if ($connection->selectOne('select to_regclass(?) as relation', [$table])?->relation !== null) {
                $connection->statement('REVOKE UPDATE, DELETE, TRUNCATE ON '.$this->quote($table)." FROM {$role}");
            }
        }
    }

    /**
     * Enable RLS and (re)create the isolation policy on every tenant table. Idempotent.
     *
     * @return list<string> the tables that are now protected
     */
    public function sync(): array
    {
        $this->provisionRole();
        $this->grantPrivileges();

        $tables = $this->tenantTables();

        foreach ($tables as $table => $column) {
            $this->protect($table, $column['nullable'], $column['numeric']);
        }

        return array_keys($tables);
    }

    /**
     * Protect a single table.
     *
     * Rows with a NULL tenant column are platform-wide catalog rows (e.g. system grading
     * scales); tenants may read them but WITH CHECK prevents creating or rewriting them.
     */
    public function protect(string $table, bool $nullableTenantColumn, bool $numericTenantColumn = true): void
    {
        $quotedTable = $this->quote($table);
        $policy = $this->quote($this->policyName());
        $column = $this->quote($this->column());
        $tenant = $this->tenantExpression($numericTenantColumn);

        $sharesNullRows = $this->sharesCatalogRows($table, $nullableTenantColumn);

        $using = $sharesNullRows
            ? "({$column} IS NULL OR {$column} = {$tenant})"
            : "({$column} = {$tenant})";

        $connection = $this->connection();

        $connection->statement("ALTER TABLE {$quotedTable} ENABLE ROW LEVEL SECURITY");
        $connection->statement("DROP POLICY IF EXISTS {$policy} ON {$quotedTable}");
        $connection->statement(
            "CREATE POLICY {$policy} ON {$quotedTable} AS PERMISSIVE FOR ALL TO PUBLIC USING {$using} WITH CHECK ({$column} = {$tenant})"
        );
    }

    /**
     * Remove every policy, disable RLS and drop the runtime role.
     */
    public function teardown(): void
    {
        $connection = $this->connection();
        $policy = $this->quote($this->policyName());

        $protected = $connection->select(
            'select tablename from pg_policies where schemaname = current_schema() and policyname = ?',
            [$this->policyName()],
        );

        foreach ($protected as $row) {
            $table = $this->quote($row->tablename);
            $connection->statement("DROP POLICY IF EXISTS {$policy} ON {$table}");
            $connection->statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }

        if ($this->roleExists()) {
            $role = $this->quote($this->role());
            $connection->statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON TABLES FROM {$role}");
            $connection->statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON SEQUENCES FROM {$role}");
            $connection->statement("DROP OWNED BY {$role}");
            $connection->statement("DROP ROLE {$role}");
        }
    }

    /**
     * Restrict the current session to a tenant: assume the runtime role and set the tenant GUC.
     */
    public function enterTenantContext(int|string $schoolId): void
    {
        $connection = $this->connection();

        $connection->statement('SET ROLE '.$this->quote($this->role()));
        $connection->select('select set_config(?, ?, false)', [$this->setting(), (string) $schoolId]);

        self::$sessionsInTenantContext[$connection->getName()] = true;
    }

    /**
     * Return the session to the login (owner) role and clear the tenant GUC, so no tenant
     * context leaks into the next request/job served by the same connection.
     */
    public function leaveTenantContext(): void
    {
        $connection = $this->connection();

        $connection->statement('RESET ROLE');
        $connection->select("select set_config(?, '', false)", [$this->setting()]);

        unset(self::$sessionsInTenantContext[$connection->getName()]);
    }

    /**
     * Whether the connection's open session was restricted to a tenant and not reset since.
     * Answered from memory, so request-boundary checks cost no database round trip.
     */
    public function hasTenantContext(): bool
    {
        return isset(self::$sessionsInTenantContext[$this->connection()->getName()]);
    }

    /**
     * Record that the connection opened a brand-new session, which starts without any
     * tenant context (it runs as the login role with the tenant setting unset).
     */
    public function forgetSessionState(): void
    {
        unset(self::$sessionsInTenantContext[$this->connection()->getName()]);
    }

    /**
     * Snapshot of the session state, used by diagnostics and the isolation experiments.
     *
     * @return array{current_user: string, session_user: string, tenant: ?string}
     */
    public function sessionState(): array
    {
        $row = $this->connection()->selectOne(
            "select current_user as current_user, session_user as session_user, NULLIF(current_setting(?, true), '') as tenant",
            [$this->setting()],
        );

        return [
            'current_user' => $row->current_user,
            'session_user' => $row->session_user,
            'tenant' => $row->tenant,
        ];
    }

    /**
     * Per-table protection status (RLS enabled, policy present).
     *
     * @return list<array{table: string, rls_enabled: bool, policy: bool}>
     */
    public function status(): array
    {
        $tables = array_keys($this->tenantTables());

        if ($tables === []) {
            return [];
        }

        $rows = $this->connection()->select(
            'select c.relname as table, c.relrowsecurity as rls_enabled,
                    exists(select 1 from pg_policies p
                            where p.schemaname = current_schema() and p.tablename = c.relname and p.policyname = ?) as policy
               from pg_class c
               join pg_namespace n on n.oid = c.relnamespace
              where n.nspname = current_schema() and c.relname = any(?::text[])
              order by c.relname',
            [$this->policyName(), '{'.implode(',', $tables).'}'],
        );

        return array_map(fn (object $row): array => [
            'table' => $row->table,
            'rls_enabled' => (bool) $row->rls_enabled,
            'policy' => (bool) $row->policy,
        ], $rows);
    }

    /**
     * Whether a nullable tenant column holds shared catalog rows (NULL school_id) that every
     * school may read, as opposed to a tenant-only table.
     */
    public function sharesCatalogRows(string $table, bool $nullableTenantColumn): bool
    {
        return $nullableTenantColumn
            && ! in_array($table, (array) config('tenancy.row_level_security.tenant_only_tables', []), true);
    }

    private function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
