<?php

namespace App\Modules\School\SessionManagement\Policies;

use App\Models\User;
use App\Modules\School\SessionManagement\Models\AcademicSession;

class AcademicSessionPolicy
{
    /**
     * Determine whether the user can view any academic sessions.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('sessions.view');
    }

    /**
     * Determine whether the user can view the academic session.
     */
    public function view(User $user, AcademicSession $academicSession): bool
    {
        return $user->hasPermissionTo('sessions.view');
    }

    /**
     * Determine whether the user can create academic sessions.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('sessions.create');
    }

    /**
     * Determine whether the user can update the academic session.
     */
    public function update(User $user, AcademicSession $academicSession): bool
    {
        return $user->hasPermissionTo('sessions.edit');
    }

    /**
     * Determine whether the user can delete the academic session.
     */
    public function delete(User $user, AcademicSession $academicSession): bool
    {
        return $user->hasPermissionTo('sessions.delete');
    }

    /**
     * Determine whether the user can restore the academic session.
     */
    public function restore(User $user, AcademicSession $academicSession): bool
    {
        return $user->hasPermissionTo('sessions.create');
    }

    /**
     * Determine whether the user can permanently delete the academic session.
     */
    public function forceDelete(User $user, AcademicSession $academicSession): bool
    {
        return false;
    }

    /**
     * Determine whether the user can set this session as current.
     */
    public function activate(User $user, AcademicSession $academicSession): bool
    {
        return $user->hasPermissionTo('sessions.activate');
    }
}

