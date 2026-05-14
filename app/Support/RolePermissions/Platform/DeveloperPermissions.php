<?php

namespace App\Support\RolePermissions\Platform;

use App\Contracts\RolePermissionSet;
use App\Permissions\DeveloperAccessApplicationPermissions;
use App\Permissions\PlanPermissions;
use App\Permissions\SubscriptionPermissions;
use App\Permissions\DomainPermissions;
use App\Permissions\ModulePermissions;

class DeveloperPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            // Developer access (full)
            DeveloperAccessApplicationPermissions::MANAGE_DEVELOPER_ACCESS,
            DeveloperAccessApplicationPermissions::GRANT_DEVELOPER_ACCESS,
            DeveloperAccessApplicationPermissions::REVOKE_DEVELOPER_ACCESS,
            // Modules (manage, no delete)
            ModulePermissions::VIEW_MODULES,
            ModulePermissions::CREATE_MODULES,
            ModulePermissions::EDIT_MODULES,
            ModulePermissions::TOGGLE_MODULES,
            // Domains (view only)
            DomainPermissions::VIEW_DOMAINS,
            // Plans & subscriptions (view only)
            PlanPermissions::VIEW_PLANS,
            SubscriptionPermissions::VIEW_SUBSCRIPTIONS,
        ];
    }
}
