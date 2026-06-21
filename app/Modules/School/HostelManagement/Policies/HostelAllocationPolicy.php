<?php

namespace App\Modules\School\HostelManagement\Policies;

use App\Models\User;
use App\Modules\School\HostelManagement\Models\HostelAllocation;
use App\Modules\School\HostelManagement\Permissions\HostelAllocationPermissions;

class HostelAllocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(HostelAllocationPermissions::VIEW_HOSTEL_ALLOCATIONS->value);
    }

    public function view(User $user, HostelAllocation $allocation): bool
    {
        return $user->can(HostelAllocationPermissions::VIEW_HOSTEL_ALLOCATIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->can(HostelAllocationPermissions::CREATE_HOSTEL_ALLOCATIONS->value);
    }

    public function update(User $user, HostelAllocation $allocation): bool
    {
        return $user->can(HostelAllocationPermissions::EDIT_HOSTEL_ALLOCATIONS->value);
    }

    public function delete(User $user, HostelAllocation $allocation): bool
    {
        return $user->can(HostelAllocationPermissions::DELETE_HOSTEL_ALLOCATIONS->value);
    }
}
