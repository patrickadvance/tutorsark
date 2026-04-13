<?php

namespace App\Modules\School\ResultManagement\Policies;

use App\Models\User;
use App\Modules\School\ResultManagement\Models\StudentResult;
use App\Modules\School\ResultManagement\Permissions\StudentResultPermissions;

class StudentResultPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(StudentResultPermissions::VIEW_STUDENT_RESULTS->value);
    }

    public function view(User $user, StudentResult $studentResult): bool
    {
        return $user->hasPermissionTo(StudentResultPermissions::VIEW_STUDENT_RESULTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(StudentResultPermissions::CREATE_STUDENT_RESULTS->value);
    }

    public function update(User $user, StudentResult $studentResult): bool
    {
        return $user->hasPermissionTo(StudentResultPermissions::EDIT_STUDENT_RESULTS->value);
    }

    public function delete(User $user, StudentResult $studentResult): bool
    {
        return $user->hasPermissionTo(StudentResultPermissions::DELETE_STUDENT_RESULTS->value);
    }

    public function restore(User $user, StudentResult $studentResult): bool
    {
        return $user->hasPermissionTo(StudentResultPermissions::CREATE_STUDENT_RESULTS->value);
    }

    public function forceDelete(User $user, StudentResult $studentResult): bool
    {
        return false;
    }
}
