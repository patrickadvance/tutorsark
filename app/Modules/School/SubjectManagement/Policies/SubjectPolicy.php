<?php

namespace App\Modules\School\SubjectManagement\Policies;

use App\Modules\School\SubjectManagement\Permissions\SubjectPermissions;
use App\Models\User;
use App\Modules\School\SubjectManagement\Models\Subject;

class SubjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(SubjectPermissions::VIEW_SUBJECTS->value);
    }

    public function view(User $user, Subject $subject): bool
    {
        return $user->hasPermissionTo(SubjectPermissions::VIEW_SUBJECTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(SubjectPermissions::CREATE_SUBJECTS->value);
    }

    public function update(User $user, Subject $subject): bool
    {
        if ($subject->is_system) {
            return false;
        }

        return $user->hasPermissionTo(SubjectPermissions::EDIT_SUBJECTS->value);
    }

    public function delete(User $user, Subject $subject): bool
    {
        if ($subject->is_system) {
            return false;
        }

        return $user->hasPermissionTo(SubjectPermissions::DELETE_SUBJECTS->value);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Subject $subject): bool
    {
        return $user->hasPermissionTo('subjects.create');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Subject $subject): bool
    {
        return false;
    }
}
