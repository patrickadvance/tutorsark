<?php

namespace App\Modules\School\ClassManagement\Policies;

use App\Modules\School\ClassManagement\Permissions\DivisionPermissions;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\Division;

class DivisionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(DivisionPermissions::VIEW_DIVISIONS->value);
    }

    public function view(User $user, Division $division): bool
    {
        return $user->hasPermissionTo(DivisionPermissions::VIEW_DIVISIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(DivisionPermissions::CREATE_DIVISIONS->value);
    }

    public function update(User $user, Division $division): bool
    {
        return $user->hasPermissionTo(DivisionPermissions::EDIT_DIVISIONS->value);
    }

    public function delete(User $user, Division $division): bool
    {
        return $user->hasPermissionTo(DivisionPermissions::DELETE_DIVISIONS->value);
    }

    public function restore(User $user, Division $division): bool
    {
        return $user->hasPermissionTo(DivisionPermissions::CREATE_DIVISIONS->value);
    }

    public function forceDelete(User $user, Division $division): bool
    {
        return false;
    }
}
