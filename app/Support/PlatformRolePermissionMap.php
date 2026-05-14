<?php

namespace App\Support;

use App\Enums\PlatformRole;
use App\Support\RolePermissions\Platform\BillingManagerPermissions;
use App\Support\RolePermissions\Platform\ContentManagerPermissions;
use App\Support\RolePermissions\Platform\CustomerSupportPermissions;
use App\Support\RolePermissions\Platform\DeveloperPermissions;
use App\Support\RolePermissions\Platform\PlatformAdminPermissions;
use App\Support\RolePermissions\Platform\SuperAdminPermissions;
use App\Support\RolePermissions\Platform\SystemAdminPermissions;

/**
 * Registry of default permission sets for each platform role.
 *
 * SUPER_ADMIN receives all platform permissions.
 * Each other role is delegated to a dedicated RolePermissionSet class,
 * keeping this registry thin and each permission set independently maintainable.
 */
class PlatformRolePermissionMap
{
    /**
     * Get the default permission values for the given platform role.
     *
     * @return list<string>
     */
    public static function for(PlatformRole $role): array
    {
        $set = static::map()[$role->value] ?? null;

        if (! $set) {
            return [];
        }

        return array_map(fn ($case) => $case->value, $set->permissions());
    }

    /**
     * Map of role string values to their RolePermissionSet instances.
     *
     * @return array<string, \App\Contracts\RolePermissionSet>
     */
    public static function map(): array
    {
        return [
            PlatformRole::SUPER_ADMIN->value      => new SuperAdminPermissions(),
            PlatformRole::PLATFORM_ADMIN->value   => new PlatformAdminPermissions(),
            PlatformRole::DEVELOPER->value        => new DeveloperPermissions(),
            PlatformRole::SYSTEM_ADMIN->value     => new SystemAdminPermissions(),
            PlatformRole::CUSTOMER_SUPPORT->value => new CustomerSupportPermissions(),
            PlatformRole::BILLING_MANAGER->value  => new BillingManagerPermissions(),
            PlatformRole::CONTENT_MANAGER->value  => new ContentManagerPermissions(),
        ];
    }
}
