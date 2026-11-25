<?php

declare(strict_types=1);
use App\Bootstrappers\PostgresRowLevelSecurityBootstrapper;
use App\Bootstrappers\PostgresSchemaBootstrapper;
use App\Bootstrappers\SchoolConfigurationBootstrapper;
use App\Bootstrappers\SpatiePermissionsBootstrapper;
use App\Models\Domain;
use App\Models\School;
use Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper;
use Stancl\Tenancy\Features\CrossDomainRedirect;
use Stancl\Tenancy\Features\TelescopeTags;
use Stancl\Tenancy\Features\TenantConfig;
use Stancl\Tenancy\Features\UserImpersonation;
use Stancl\Tenancy\Features\ViteBundler;
use Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager;
use Stancl\Tenancy\TenantDatabaseManagers\PostgreSQLDatabaseManager;
use Stancl\Tenancy\TenantDatabaseManagers\SQLiteDatabaseManager;

return [
    'tenant_model' => School::class,
    'id_generator' => null, // Stancl\Tenancy\UUIDGenerator::class,

    'domain_model' => Domain::class,

    /**
     * The list of domains hosting your central app.
     *
     * Only relevant if you're using the domain or subdomain identification middleware.
     */
    'central_domains' => [
        env('APP_DOMAIN', 'localhost'),
        env('STAFF_DOMAIN', 'staff.localhost'),
    ],

    /**
     * Tenancy bootstrappers are executed when tenancy is initialized.
     * Their responsibility is making Laravel features tenant-aware.
     *
     * To configure their behavior, see the config keys below.
     */
    'bootstrappers' => [
        // Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper::class,
        // Stancl\Tenancy\Bootstrappers\CacheTenancyBootstrapper::class,
        // Stancl\Tenancy\Bootstrappers\FilesystemTenancyBootstrapper::class,
        QueueTenancyBootstrapper::class,
        // Stancl\Tenancy\Bootstrappers\RedisTenancyBootstrapper::class, // Note: phpredis is needed

        // Your custom bootstrappers
        // The isolation bootstrappers must run first so every query made by later bootstrappers is
        // already tenant-restricted. Only the one matching `isolation` below does anything.
        PostgresRowLevelSecurityBootstrapper::class,
        PostgresSchemaBootstrapper::class,
        SpatiePermissionsBootstrapper::class,
        SchoolConfigurationBootstrapper::class,
    ],

    /**
     * Database-level tenant isolation strategy (research experiments E1–E5).
     *
     *  - 'rls'    shared schema: every school's rows live in the same public tables, isolated by
     *             PostgreSQL Row-Level Security (the primary model of the proposal);
     *  - 'schema' schema-per-tenant: every RLS-protected table is copied into one PostgreSQL schema
     *             per school and the session's search_path selects it (the E5 comparator).
     *
     * Both modes run the same application code; only the isolation bootstrapper differs.
     */
    'isolation' => env('TENANCY_ISOLATION', 'rls'),

    /**
     * Schema-per-tenant comparator (isolation = 'schema'). Each school gets the schema
     * "{prefix}{school id}" holding a copy of every RLS-protected table (see row_level_security
     * below for the table set). Shared catalog rows (school_id NULL) are copied in when the
     * schema is provisioned; everything else stays in `public`, reached through the search_path.
     */
    'schema_per_tenant' => [
        'prefix' => 'school_',
    ],

    /**
     * PostgreSQL Row-Level Security (database-level tenant isolation).
     *
     * Every public table carrying the tenant column gets a `tenant_isolation` policy that only
     * exposes rows whose school_id matches the `setting` GUC. While tenancy is initialised the
     * default connection switches to the restricted `role` (NOBYPASSRLS, not the table owner),
     * so the policies are enforced even if application-level scopes are bypassed. Outside a
     * tenant context (central / platform staff, migrations, seeders) the owner role is used.
     *
     * Missing tenant context fails closed: the policy compares against NULL and returns no rows.
     */
    'row_level_security' => [
        'enabled' => env('TENANCY_RLS_ENABLED', env('TENANCY_ISOLATION', 'rls') === 'rls'),
        'role' => env('TENANCY_RLS_ROLE', 'tutorsark_app'),
        'setting' => 'app.current_school_id',
        'column' => 'school_id',
        'policy' => 'tenant_isolation',

        /**
         * Tables read across schools by design, protected at the application layer only:
         * - schoolables: a user's membership of several schools (school switcher, login).
         * - notifications: per-user inbox spanning schools, filtered in the app.
         * - roles / model_has_roles / model_has_permissions: Spatie team tables whose
         *   permission cache is shared across tenants.
         */
        /**
         * Tables whose nullable school_id marks platform-level rows that schools must never
         * see (by default null rows are shared catalogue data readable by every school).
         */
        'tenant_only_tables' => [
            'audit_logs',
        ],

        /**
         * Tables the runtime role may only INSERT into and SELECT from (no UPDATE/DELETE),
         * so entries cannot be rewritten even through a compromised application.
         */
        'append_only_tables' => [
            'audit_logs',
        ],

        'excluded_tables' => [
            'schoolables',
            'notifications',
            'roles',
            'model_has_roles',
            'model_has_permissions',
        ],
    ],

    /**
     * Database tenancy config. Used by DatabaseTenancyBootstrapper.
     */
    'database' => [
        'central_connection' => env('DB_CONNECTION', 'central'),

        /**
         * Connection used as a "template" for the dynamically created tenant database connection.
         * Note: don't name your template connection tenant. That name is reserved by package.
         */
        'template_tenant_connection' => null,

        /**
         * Tenant database names are created like this:
         * prefix + tenant_id + suffix.
         */
        'prefix' => 'tutorsark_',
        'suffix' => '_school',

        /**
         * TenantDatabaseManagers are classes that handle the creation & deletion of tenant databases.
         */
        'managers' => [
            'sqlite' => SQLiteDatabaseManager::class,
            'mysql' => MySQLDatabaseManager::class,
            'pgsql' => PostgreSQLDatabaseManager::class,

        /**
         * Use this database manager for MySQL to have a DB user created for each tenant database.
         * You can customize the grants given to these users by changing the $grants property.
         */
            // 'mysql' => Stancl\Tenancy\TenantDatabaseManagers\PermissionControlledMySQLDatabaseManager::class,

        /**
         * Disable the pgsql manager above, and enable the one below if you
         * want to separate tenant DBs by schemas rather than databases.
         */
            // 'pgsql' => Stancl\Tenancy\TenantDatabaseManagers\PostgreSQLSchemaManager::class, // Separate by schema instead of database
        ],
    ],

    /**
     * Cache tenancy config. Used by CacheTenancyBootstrapper.
     *
     * This works for all Cache facade calls, cache() helper
     * calls and direct calls to injected cache stores.
     *
     * Each key in cache will have a tag applied on it. This tag is used to
     * scope the cache both when writing to it and when reading from it.
     *
     * You can clear cache selectively by specifying the tag.
     */
    'cache' => [
        'tag_base' => 'tutorsark_school_', // This tag_base, followed by the tenant_id, will form a tag that will be applied on each cache call.
    ],

    /**
     * Filesystem tenancy config. Used by FilesystemTenancyBootstrapper.
     * https://tenancyforlaravel.com/docs/v3/tenancy-bootstrappers/#filesystem-tenancy-boostrapper.
     */
    'filesystem' => [
        /**
         * Each disk listed in the 'disks' array will be suffixed by the suffix_base, followed by the tenant_id.
         */
        'suffix_base' => 'tutorsark_school_',
        'disks' => [
            'local',
            'public',
            // 's3',
        ],

        /**
         * Use this for local disks.
         *
         * See https://tenancyforlaravel.com/docs/v3/tenancy-bootstrappers/#filesystem-tenancy-boostrapper
         */
        'root_override' => [
            // Disks whose roots should be overridden after storage_path() is suffixed.
            'local' => '%storage_path%/app/',
            'public' => '%storage_path%/app/public/',
        ],

        /**
         * Should storage_path() be suffixed.
         *
         * Note: Disabling this will likely break local disk tenancy. Only disable this if you're using an external file storage service like S3.
         *
         * For the vast majority of applications, this feature should be enabled. But in some
         * edge cases, it can cause issues (like using Passport with Vapor - see #196), so
         * you may want to disable this if you are experiencing these edge case issues.
         */
        'suffix_storage_path' => true,

        /**
         * By default, asset() calls are made multi-tenant too. You can use global_asset() and mix()
         * for global, non-tenant-specific assets. However, you might have some issues when using
         * packages that use asset() calls inside the tenant app. To avoid such issues, you can
         * disable asset() helper tenancy and explicitly use tenant_asset() calls in places
         * where you want to use tenant-specific assets (product images, avatars, etc).
         */
        'asset_helper_tenancy' => false, // true by default
    ],

    /**
     * Redis tenancy config. Used by RedisTenancyBootstrapper.
     *
     * Note: You need phpredis to use Redis tenancy.
     *
     * Note: You don't need to use this if you're using Redis only for cache.
     * Redis tenancy is only relevant if you're making direct Redis calls,
     * either using the Redis facade or by injecting it as a dependency.
     */
    'redis' => [
        'prefix_base' => 'tutorsark_school_', // Each key in Redis will be prepended by this prefix_base, followed by the tenant id.
        'prefixed_connections' => [ // Redis connections whose keys are prefixed, to separate one tenant's keys from another.
            // 'default',
        ],
    ],

    /**
     * Features are classes that provide additional functionality
     * not needed for tenancy to be bootstrapped. They are run
     * regardless of whether tenancy has been initialized.
     *
     * See the documentation page for each class to
     * understand which ones you want to enable.
     */
    'features' => [
        UserImpersonation::class,
        TelescopeTags::class,
        // Stancl\Tenancy\Features\UniversalRoutes::class, // https://tenancyforlaravel.com/docs/v3/features/universal-routes
        TenantConfig::class, // https://tenancyforlaravel.com/docs/v3/features/tenant-config
        CrossDomainRedirect::class, // https://tenancyforlaravel.com/docs/v3/features/cross-domain-redirect
        ViteBundler::class,
    ],

    /**
     * Should tenancy routes be registered.
     *
     * Tenancy routes include tenant asset routes. By default, this route is
     * enabled. But it may be useful to disable them if you use external
     * storage (e.g. S3 / Dropbox) or have a custom asset controller.
     */
    'routes' => true,

    /**
     * Parameters used by the tenants:migrate command.
     */
    'migration_parameters' => [
        '--force' => true, // This needs to be true to run migrations in production.
        '--path' => [database_path('migrations/school')],
        '--realpath' => true,
    ],

    /**
     * Parameters used by the tenants:seed command.
     */
    'seeder_parameters' => [
        '--class' => 'DatabaseSeeder', // root seeder class
        // '--force' => true, // This needs to be true to seed tenant databases in production
    ],
];
