<?php

namespace App\Policies;

use App\Modules\School\SystemSettings\Permissions\ConfigurationPermissions;
use App\Models\Configuration;
use App\Models\User;

class ConfigurationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(ConfigurationPermissions::VIEW_CONFIGURATIONS->value);
    }

    public function view(User $user, Configuration $configuration): bool
    {
        return $user->hasPermissionTo(ConfigurationPermissions::VIEW_CONFIGURATIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(ConfigurationPermissions::CREATE_CONFIGURATIONS->value);
    }

    public function update(User $user, Configuration $configuration): bool
    {
        return $user->hasPermissionTo(ConfigurationPermissions::EDIT_CONFIGURATIONS->value);
    }

    public function delete(User $user, Configuration $configuration): bool
    {
        return $user->hasPermissionTo(ConfigurationPermissions::DELETE_CONFIGURATIONS->value);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Configuration $configuration): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Configuration $configuration): bool
    {
        return false;
    }
}
