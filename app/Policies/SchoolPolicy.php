<?php

namespace App\Policies;

use App\Permissions\SchoolPermissions;
use App\Models\School;
use App\Models\User;

class SchoolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(SchoolPermissions::VIEW_SCHOOLS->value);
    }

    public function view(User $user, School $school): bool
    {
        return $user->hasPermissionTo(SchoolPermissions::VIEW_SCHOOLS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(SchoolPermissions::CREATE_SCHOOLS->value);
    }

    public function update(User $user, School $school): bool
    {
        return $user->hasPermissionTo(SchoolPermissions::EDIT_SCHOOLS->value);
    }

    public function delete(User $user, School $school): bool
    {
        return $user->hasPermissionTo(SchoolPermissions::DELETE_SCHOOLS->value);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, School $school): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, School $school): bool
    {
        return false;
    }

    /**
     * Determine whether the user can impersonate users in the school.
     */
    public function impersonateUsers(User $user, School $school): bool
    {
        // Add your authorization logic here
        // For example: only super admins or school owners can impersonate

        // Example: Check if user is a super admin
        // return $user->hasRole('super-admin');

        // Example: Check if user owns or manages the school
        // return $user->schools()->where('schools.id', $school->id)->exists();

        // For now, return true for authenticated users
        // Update this with your actual authorization logic
        return true;
    }
}
