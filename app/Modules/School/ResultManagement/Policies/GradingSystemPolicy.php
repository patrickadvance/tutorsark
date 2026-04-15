<?php

namespace App\Modules\School\ResultManagement\Policies;

use App\Modules\School\ResultManagement\Permissions\GradingSystemPermissions;
use App\Models\User;
use App\Modules\School\ResultManagement\Models\GradingSystem;

class GradingSystemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(GradingSystemPermissions::VIEW_GRADING_SYSTEMS->value);
    }

    public function view(User $user, GradingSystem $gradingSystem): bool
    {
        return $user->hasPermissionTo(GradingSystemPermissions::VIEW_GRADING_SYSTEMS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(GradingSystemPermissions::CREATE_GRADING_SYSTEMS->value);
    }

public function update(User $user, GradingSystem $gradingSystem): bool
    {
        if ($gradingSystem->isSystem()) {
            return false;
        }

        return $user->hasPermissionTo(GradingSystemPermissions::EDIT_GRADING_SYSTEMS->value);
    }

    public function delete(User $user, GradingSystem $gradingSystem): bool
    {
        if ($gradingSystem->isSystem()) {
            return false;
        }

        return $user->hasPermissionTo(GradingSystemPermissions::DELETE_GRADING_SYSTEMS->value);
    }

    public function restore(User $user, GradingSystem $gradingSystem): bool
    {
        if ($gradingSystem->isSystem()) {
            return false;
        }

        return $user->hasPermissionTo(GradingSystemPermissions::CREATE_GRADING_SYSTEMS->value);
    }

    public function forceDelete(User $user, GradingSystem $gradingSystem): bool
    {
        return false;
    }
}
