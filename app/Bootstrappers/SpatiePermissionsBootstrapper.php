<?php

namespace App\Bootstrappers;

use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;


class SpatiePermissionsBootstrapper implements TenancyBootstrapper
{
    public function __construct(
        protected PermissionRegistrar $registrar,
    ) {}

    public function bootstrap(Tenant $tenant): void
    {
        $this->registrar->forgetCachedPermissions();
        $this->registrar->cacheKey = 'spatie.permission.cache.tenant.' . $tenant->getTenantKey();
        setPermissionsTeamId($tenant->getTenantKey());

        // Check if their is an authenticated user.
        if (Auth::check()) {

            // Get the authenticated user
            $user = Auth::user();

            // unset cached model relations so new team relations will get reloaded
            $user->unsetRelation('roles')->unsetRelation('permissions');

            // Reload the roles and permissions from the database
            $roles = $user->roles;
            $permissions = $user->permissions;

            // Set the relationships back
            $user->setRelation('roles', $roles)->setRelation('permissions', $permissions);
        }
    }

    public function revert(): void
    {
        $this->registrar->forgetCachedPermissions();
        $this->registrar->cacheKey = 'spatie.permission.cache';
        setPermissionsTeamId(null);
    }
}