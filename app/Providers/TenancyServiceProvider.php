<?php

declare(strict_types=1);

namespace App\Providers;

use App\Bootstrappers\PostgresRowLevelSecurityBootstrapper;
use App\Bootstrappers\PostgresSchemaBootstrapper;
use App\Http\Middleware\EnsureProfileIsComplete;
use App\Jobs\AssignDefaultRolePermissions;
use App\Jobs\AssignSchoolAdmin;
use App\Jobs\AssignSchoolAdminPermissions;
// use App\Jobs\CreateFrameworkDirectoriesForSchool; // FilesystemTenancyBootstrapper disabled
use App\Jobs\CreateDefaultRolesForSchool;
use App\Jobs\SeedDefaultClassStructureForSchool;
use App\Jobs\SetupSchoolAdminDepartment;
use App\Listeners\Tenancy\DropTenantSchema;
use App\Listeners\Tenancy\ProvisionTenantSchema;
use App\Support\Tenancy\RowLevelSecurity;
use App\Support\Tenancy\SchemaPerTenant;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Stancl\JobPipeline\JobPipeline;
// use Stancl\Tenancy\Controllers\TenantAssetsController; // FilesystemTenancyBootstrapper disabled
use Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Features\TenantConfig;
use Stancl\Tenancy\Features\UniversalRoutes;
use Stancl\Tenancy\Features\UserImpersonation;
use Stancl\Tenancy\Jobs;
use Stancl\Tenancy\Listeners;
use Stancl\Tenancy\Middleware;
use Stancl\Tenancy\Middleware\CheckTenantForMaintenanceMode;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\InitializeTenancyByRequestData;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Stancl\Tenancy\Middleware\ScopeSessions;

class TenancyServiceProvider extends ServiceProvider
{
    // By default, no namespace is used to support the callable array syntax.
    public static string $controllerNamespace = '';

    public function events()
    {
        return [
            // Tenant events
            Events\CreatingTenant::class => [],
            Events\TenantCreated::class => [
                ProvisionTenantSchema::class, // schema-per-tenant comparator only; must precede the setup jobs
                JobPipeline::make([
                    // Jobs\CreateDatabase::class,
                    // Jobs\MigrateDatabase::class,
                    // Jobs\SeedDatabase::class,

                    // Your own jobs to prepare the tenant.
                    // Provision API keys, create S3 buckets, anything you want!

                    // CreateFrameworkDirectoriesForSchool::class, // FilesystemTenancyBootstrapper disabled
                    CreateDefaultRolesForSchool::class,
                    AssignSchoolAdminPermissions::class,
                    AssignDefaultRolePermissions::class,
                    AssignSchoolAdmin::class,
                    SetupSchoolAdminDepartment::class,
                    SeedDefaultClassStructureForSchool::class,
                ])->send(function (Events\TenantCreated $event) {
                    return $event->tenant;
                })->shouldBeQueued(true), // `false` by default, but you probably want to make this `true` for production.
            ],
            Events\SavingTenant::class => [],
            Events\TenantSaved::class => [],
            Events\UpdatingTenant::class => [],
            Events\TenantUpdated::class => [
                JobPipeline::make([
                    AssignSchoolAdmin::class,
                    SetupSchoolAdminDepartment::class,
                ])->send(function (Events\TenantUpdated $event) {
                    return $event->tenant;
                })->shouldBeQueued(true),
            ],
            Events\DeletingTenant::class => [],
            Events\TenantDeleted::class => [
                // No DeleteDatabase job: schools share one database (no database-per-tenant).
                DropTenantSchema::class, // schema-per-tenant comparator only
            ],

            // Domain events
            Events\CreatingDomain::class => [],
            Events\DomainCreated::class => [],
            Events\SavingDomain::class => [],
            Events\DomainSaved::class => [],
            Events\UpdatingDomain::class => [],
            Events\DomainUpdated::class => [],
            Events\DeletingDomain::class => [],
            Events\DomainDeleted::class => [],

            // Database events
            Events\DatabaseCreated::class => [],
            Events\DatabaseMigrated::class => [],
            Events\DatabaseSeeded::class => [],
            Events\DatabaseRolledBack::class => [],
            Events\DatabaseDeleted::class => [],

            // Tenancy events
            Events\InitializingTenancy::class => [],
            Events\TenancyInitialized::class => [
                Listeners\BootstrapTenancy::class,
            ],

            Events\EndingTenancy::class => [],
            Events\TenancyEnded::class => [
                Listeners\RevertToCentralContext::class,
            ],

            Events\BootstrappingTenancy::class => [],
            Events\TenancyBootstrapped::class => [],
            Events\RevertingToCentralContext::class => [],
            Events\RevertedToCentralContext::class => [],

            // Resource syncing
            Events\SyncedResourceSaved::class => [
                Listeners\UpdateSyncedResource::class,
            ],

            // Fired only when a synced resource is changed in a different DB than the origin DB (to avoid infinite loops)
            Events\SyncedResourceChangedInForeignDatabase::class => [],
        ];
    }

    public function register()
    {
        //
    }

    /**
     * Keep PostgreSQL RLS consistent with the schema and the session state.
     *
     * - After any migration run, protect newly created tenant tables (only once the
     *   RLS migration has provisioned the runtime role, so rollbacks stay rolled back).
     * - After a (re)connect of the default connection, re-apply the active tenant
     *   context so a fresh owner-role session can never bypass the policies.
     */
    protected function bootRowLevelSecurity(): void
    {
        Event::listen(MigrationsEnded::class, function (): void {
            $rowLevelSecurity = app(RowLevelSecurity::class);

            if ($rowLevelSecurity->isSupported() && $rowLevelSecurity->roleExists()) {
                $rowLevelSecurity->sync();
            }
        });

        Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event): void {
            if ($event->connectionName === config('database.default')) {
                app(RowLevelSecurity::class)->forgetSessionState();
                app(SchemaPerTenant::class)->forgetSessionState();
                app(PostgresRowLevelSecurityBootstrapper::class)->reapplyAfterReconnect();
                app(PostgresSchemaBootstrapper::class)->reapplyAfterReconnect();
            }
        });
    }

    public function boot()
    {
        // Set the tenant ID column globally for all models
        BelongsToTenant::$tenantIdColumn = 'school_id';

        // Boot events and map routes
        $this->bootEvents();
        $this->bootRowLevelSecurity();
        $this->mapRoutes();

        // Make Tenancy Middleware Highest Priority
        $this->makeTenancyMiddlewareHighestPriority();

        // Tenancy Middleware Settings
        InitializeTenancyByDomain::$onFail = fn () => redirect(config('app.url'));
        InitializeTenancyByRequestData::$onFail = fn () => abort(404, 'School not identified');
        InitializeTenancyByRequestData::$header = 'X-School';
        // InitializeTenancyByRequestData::$queryParameter = 'school_id';

        // Tenancy Features Configuration
        // TenantAssetsController::$tenancyMiddleware = InitializeTenancyByDomain::class; // FilesystemTenancyBootstrapper disabled
        UserImpersonation::$ttl = 300; // 5 minutes
        UniversalRoutes::$identificationMiddlewares = [
            InitializeTenancyByDomain::class,
            Middleware\InitializeTenancyBySubdomain::class,
            InitializeTenancyByRequestData::class,
        ];
        TenantConfig::$storageToConfigMap = [
            'data' => [
                'school.data',
            ],
        ];

        // Tenancy Bootstrapper Settings
        QueueTenancyBootstrapper::$forceRefresh = true;

        // Make use of this when using multi-database (Comment by Patrick)
        // DomainTenantResolver::$shouldCache = true;
        // PathTenantResolver::$shouldCache = true;
        // RequestDataTenantResolver::$shouldCache = true;
    }

    protected function bootEvents()
    {
        foreach ($this->events() as $event => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof JobPipeline) {
                    $listener = $listener->toListener();
                }

                Event::listen($event, $listener);
            }
        }
    }

    protected function mapRoutes()
    {
        $this->app->booted(function () {
            if (file_exists(base_path('routes/school/web/index.php'))) {
                Route::namespace(static::$controllerNamespace)
                    ->middleware([
                        'web',
                        InitializeTenancyByDomain::class,
                        PreventAccessFromCentralDomains::class,
                        ScopeSessions::class,
                        CheckTenantForMaintenanceMode::class,
                        EnsureProfileIsComplete::class,
                    ])
                    ->name('school.')
                    ->group(base_path('routes/school/web/index.php'));
            }

            if (file_exists(base_path('routes/school/api/index.php'))) {
                Route::namespace(static::$controllerNamespace)
                    ->middleware([
                        'api',
                        InitializeTenancyByDomain::class,
                        CheckTenantForMaintenanceMode::class,
                        PreventAccessFromCentralDomains::class,
                    ])
                    ->prefix('api')
                    ->name('school.api.')
                    ->group(base_path('routes/school/api/index.php'));
            }
        });
    }

    protected function makeTenancyMiddlewareHighestPriority()
    {
        $tenancyMiddleware = [
            // Even higher priority than the initialization middleware
            PreventAccessFromCentralDomains::class,

            InitializeTenancyByDomain::class,
            Middleware\InitializeTenancyBySubdomain::class,
            Middleware\InitializeTenancyByDomainOrSubdomain::class,
            Middleware\InitializeTenancyByPath::class,
            InitializeTenancyByRequestData::class,
        ];

        foreach (array_reverse($tenancyMiddleware) as $middleware) {
            /** @var Kernel $kernel */
            $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
            $kernel->prependToMiddlewarePriority($middleware);
        }
    }
}
