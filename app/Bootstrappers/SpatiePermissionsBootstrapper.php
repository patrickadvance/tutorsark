<?php

namespace App\Bootstrappers;

use App\Support\Tenancy\TenantAwarePermissionRegistrar;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

/**
 * Scopes Spatie permissions to the current school (team) and to that school's cache entry.
 *
 * Only the in-memory permission collection is dropped when the tenant changes; the cache
 * entries themselves are kept, so a request does not reload every permission from the
 * database. Entries are invalidated when definitions change (TenantAwarePermissionRegistrar).
 */
class SpatiePermissionsBootstrapper implements TenancyBootstrapper
{
    public function __construct(
        protected PermissionRegistrar $registrar,
    ) {}

    public function bootstrap(Tenant $tenant): void
    {
        $this->registrar->clearPermissionsCollection();
        $this->registrar->cacheKey = TenantAwarePermissionRegistrar::tenantCacheKey($tenant->getTenantKey());
        setPermissionsTeamId($tenant->getTenantKey());

        if (Auth::check()) {
            $user = Auth::user();

            // Drop relations loaded before the team was set, so the school's roles are reloaded.
            $user->unsetRelation('roles')->unsetRelation('permissions');

            $roles = $user->roles;
            $permissions = $user->permissions;

            $user->setRelation('roles', $roles)->setRelation('permissions', $permissions);
        }
    }

    public function revert(): void
    {
        $this->registrar->clearPermissionsCollection();
        $this->registrar->cacheKey = (string) config('permission.cache.key');
        setPermissionsTeamId(null);
    }
}
