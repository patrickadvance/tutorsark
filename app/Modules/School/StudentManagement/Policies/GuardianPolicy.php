<?php

namespace App\Modules\School\StudentManagement\Policies;

use App\Modules\School\StudentManagement\Permissions\GuardianPermissions;
use App\Models\User;
use App\Modules\School\StudentManagement\Models\Guardian;

class GuardianPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(GuardianPermissions::VIEW_GUARDIANS->value);
    }

    public function view(User $user, Guardian $guardian): bool
    {
        return $user->hasPermissionTo(GuardianPermissions::VIEW_GUARDIANS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(GuardianPermissions::EDIT_GUARDIANS->value);
    }

    public function update(User $user, Guardian $guardian): bool
    {
        return $user->hasPermissionTo(GuardianPermissions::EDIT_GUARDIANS->value);
    }

    public function delete(User $user, Guardian $guardian): bool
    {
        return $user->hasPermissionTo(GuardianPermissions::EDIT_GUARDIANS->value);
    }
}
