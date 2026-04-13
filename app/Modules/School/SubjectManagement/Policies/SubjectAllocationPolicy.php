<?php

namespace App\Modules\School\SubjectManagement\Policies;

use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Models\User;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;

class SubjectAllocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS->value);
    }

    public function view(User $user, SubjectAllocation $allocation): bool
    {
        return $user->hasPermissionTo(SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(SubjectAllocationPermissions::CREATE_SUBJECT_ALLOCATIONS->value);
    }

    public function update(User $user, SubjectAllocation $allocation): bool
    {
        return $user->hasPermissionTo(SubjectAllocationPermissions::EDIT_SUBJECT_ALLOCATIONS->value);
    }

    public function delete(User $user, SubjectAllocation $allocation): bool
    {
        return $user->hasPermissionTo(SubjectAllocationPermissions::DELETE_SUBJECT_ALLOCATIONS->value);
    }

    public function restore(User $user, SubjectAllocation $allocation): bool
    {
        return $user->hasPermissionTo(SubjectAllocationPermissions::CREATE_SUBJECT_ALLOCATIONS->value);
    }

    public function forceDelete(User $user, SubjectAllocation $allocation): bool
    {
        return false;
    }
}
