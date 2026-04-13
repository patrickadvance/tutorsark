<?php

namespace App\Modules\School\ClassManagement\Policies;

use App\Modules\School\ClassManagement\Permissions\SchoolClassPermissions;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\SchoolClass;

class SchoolClassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(SchoolClassPermissions::VIEW_CLASSES->value);
    }

    public function view(User $user, SchoolClass $schoolClass): bool
    {
        return $user->hasPermissionTo(SchoolClassPermissions::VIEW_CLASSES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(SchoolClassPermissions::CREATE_CLASSES->value);
    }

    public function update(User $user, SchoolClass $schoolClass): bool
    {
        return $user->hasPermissionTo(SchoolClassPermissions::EDIT_CLASSES->value);
    }

    public function delete(User $user, SchoolClass $schoolClass): bool
    {
        return $user->hasPermissionTo(SchoolClassPermissions::DELETE_CLASSES->value);
    }

    public function restore(User $user, SchoolClass $schoolClass): bool
    {
        return $user->hasPermissionTo(SchoolClassPermissions::CREATE_CLASSES->value);
    }

    public function forceDelete(User $user, SchoolClass $schoolClass): bool
    {
        return false;
    }
}
