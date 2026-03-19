<?php

namespace App\Modules\School\SubjectManagement\Policies;

use App\Models\User;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;

class SubjectAllocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('subject-allocations.view');
    }

    public function view(User $user, SubjectAllocation $allocation): bool
    {
        return $user->hasPermissionTo('subject-allocations.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('subject-allocations.create');
    }

    public function update(User $user, SubjectAllocation $allocation): bool
    {
        return $user->hasPermissionTo('subject-allocations.edit');
    }

    public function delete(User $user, SubjectAllocation $allocation): bool
    {
        return $user->hasPermissionTo('subject-allocations.delete');
    }

    public function restore(User $user, SubjectAllocation $allocation): bool
    {
        return $user->hasPermissionTo('subject-allocations.create');
    }

    public function forceDelete(User $user, SubjectAllocation $allocation): bool
    {
        return false;
    }
}
