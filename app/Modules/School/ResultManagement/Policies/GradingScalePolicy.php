<?php

namespace App\Modules\School\ResultManagement\Policies;

use App\Models\User;
use App\Modules\School\ResultManagement\Models\GradingScale;
use App\Modules\School\ResultManagement\Permissions\GradingScalePermissions;

class GradingScalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(GradingScalePermissions::VIEW_GRADING_SCALES->value);
    }

    public function view(User $user, GradingScale $gradingScale): bool
    {
        return $user->hasPermissionTo(GradingScalePermissions::VIEW_GRADING_SCALES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(GradingScalePermissions::CREATE_GRADING_SCALES->value);
    }

    public function update(User $user, GradingScale $gradingScale): bool
    {
        return $user->hasPermissionTo(GradingScalePermissions::EDIT_GRADING_SCALES->value);
    }

    public function delete(User $user, GradingScale $gradingScale): bool
    {
        return $user->hasPermissionTo(GradingScalePermissions::DELETE_GRADING_SCALES->value);
    }

    public function restore(User $user, GradingScale $gradingScale): bool
    {
        return $user->hasPermissionTo(GradingScalePermissions::CREATE_GRADING_SCALES->value);
    }

    public function forceDelete(User $user, GradingScale $gradingScale): bool
    {
        return false;
    }
}
