<?php

namespace App\Listeners\Octane;

use App\Support\Tenancy\RowLevelSecurity;
use App\Support\Tenancy\SchemaPerTenant;
use Illuminate\Foundation\Application;
use Spatie\Permission\PermissionRegistrar;
use Stancl\Tenancy\Tenancy;

/**
 * Returns a long-lived Octane worker to the central (no tenant) context.
 *
 * Under PHP-FPM every request starts in a fresh process. An Octane worker instead serves
 * many requests from one booted application, and services resolved while booting (the
 * database manager and its open PostgreSQL sessions, the permission registrar) are shared
 * by all of them. A tenant context left behind by one request would therefore apply to
 * the next one, possibly a request for a different school.
 *
 * Registered for both ends of every Octane operation (request, task, tick):
 *  - on termination it ends tenancy, which runs every bootstrapper's revert (RLS role and
 *    tenant setting or school search_path, Spatie team, school configuration, queue tenancy);
 *  - on receipt it repeats the reset as a fail-safe, because a worker error that escapes
 *    the HTTP kernel skips the termination events.
 *
 * Each step is checked first, so the normal path costs no database round trip.
 */
class ResetTenantContext
{
    /**
     * Handle an Octane operation event (it carries the sandbox application of that operation).
     */
    public function handle(object $event): void
    {
        $this->reset($event->sandbox);
    }

    public function reset(Application $app): void
    {
        if ($app->resolved(Tenancy::class) && $app->make(Tenancy::class)->initialized) {
            $app->make(Tenancy::class)->end();
        }

        $rowLevelSecurity = $app->make(RowLevelSecurity::class);

        if ($rowLevelSecurity->hasTenantContext()) {
            $rowLevelSecurity->leaveTenantContext();
        }

        $schemaPerTenant = $app->make(SchemaPerTenant::class);

        if ($schemaPerTenant->hasTenantContext()) {
            $schemaPerTenant->leaveTenantContext();
        }

        if ($app->resolved(PermissionRegistrar::class)) {
            $registrar = $app->make(PermissionRegistrar::class);

            if ($registrar->getPermissionsTeamId() !== null) {
                $registrar->setPermissionsTeamId(null);
                $registrar->cacheKey = (string) $app['config']->get('permission.cache.key');
                $registrar->clearPermissionsCollection();
            }
        }
    }
}
