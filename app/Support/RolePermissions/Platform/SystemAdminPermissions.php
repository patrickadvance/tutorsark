<?php

namespace App\Support\RolePermissions\Platform;

use App\Contracts\RolePermissionSet;
use App\Permissions\PlanPermissions;
use App\Permissions\DomainPermissions;
use App\Permissions\ModulePermissions;
use App\Permissions\SchoolPermissions;

class SystemAdminPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            // Modules (full)
            ModulePermissions::VIEW_MODULES,
            ModulePermissions::CREATE_MODULES,
            ModulePermissions::EDIT_MODULES,
            ModulePermissions::DELETE_MODULES,
            ModulePermissions::TOGGLE_MODULES,
            // Domains (full)
            DomainPermissions::VIEW_DOMAINS,
            DomainPermissions::CREATE_DOMAINS,
            DomainPermissions::EDIT_DOMAINS,
            DomainPermissions::DELETE_DOMAINS,
            // Schools (view + settings)
            SchoolPermissions::VIEW_SCHOOLS,
            SchoolPermissions::MANAGE_SCHOOL_SETTINGS,
            // Plans (view only)
            PlanPermissions::VIEW_PLANS,
        ];
    }
}
