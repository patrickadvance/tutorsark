<?php

namespace App\Modules\School\StudentManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\StudentManagement\Models\Guardian;

class GuardianPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_STUDENTS->value);
    }

    public function view(User $user, Guardian $guardian): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_STUDENTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::EDIT_STUDENTS->value);
    }

    public function update(User $user, Guardian $guardian): bool
    {
        return $user->hasPermissionTo(PermissionEnum::EDIT_STUDENTS->value);
    }

    public function delete(User $user, Guardian $guardian): bool
    {
        return $user->hasPermissionTo(PermissionEnum::EDIT_STUDENTS->value);
    }
}
