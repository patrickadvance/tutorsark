<?php

namespace App\Support\RolePermissions\Platform;

use App\Contracts\RolePermissionSet;
use App\Permissions\ModulePermissions;
use App\Permissions\ReviewPermissions;

class ContentManagerPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            // Reviews (full)
            ReviewPermissions::VIEW_REVIEWS,
            ReviewPermissions::CREATE_REVIEWS,
            ReviewPermissions::EDIT_REVIEWS,
            ReviewPermissions::DELETE_REVIEWS,
            // Modules (view only)
            ModulePermissions::VIEW_MODULES,
        ];
    }
}
