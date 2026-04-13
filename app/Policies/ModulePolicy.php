<?php

namespace App\Policies;

use App\Permissions\ModulePermissions;
use App\Models\Module;
use App\Models\User;

class ModulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(ModulePermissions::VIEW_MODULES->value);
    }

    public function view(User $user, Module $module): bool
    {
        return $user->hasPermissionTo(ModulePermissions::VIEW_MODULES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(ModulePermissions::CREATE_MODULES->value);
    }

    public function update(User $user, Module $module): bool
    {
        return $user->hasPermissionTo(ModulePermissions::EDIT_MODULES->value);
    }

    public function toggle(User $user, Module $module): bool
    {
        return $user->hasPermissionTo(ModulePermissions::TOGGLE_MODULES->value);
    }

    public function delete(User $user, Module $module): bool
    {
        return $user->hasPermissionTo(ModulePermissions::DELETE_MODULES->value);
    }

    public function restore(User $user, Module $module): bool
    {
        return $user->hasPermissionTo(ModulePermissions::CREATE_MODULES->value);
    }

    public function forceDelete(User $user, Module $module): bool
    {
        return false;
    }
}
