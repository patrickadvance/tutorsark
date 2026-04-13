<?php

namespace App\Modules\School\FeesManagement\Policies;

use App\Modules\School\FeesManagement\Permissions\FeeStructurePermissions;
use App\Models\User;
use App\Modules\School\FeesManagement\Models\FeeStructure;

class FeeStructurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(FeeStructurePermissions::VIEW_FEE_STRUCTURES->value);
    }

    public function view(User $user, FeeStructure $feeStructure): bool
    {
        return $user->hasPermissionTo(FeeStructurePermissions::VIEW_FEE_STRUCTURES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(FeeStructurePermissions::CREATE_FEE_STRUCTURES->value);
    }

    public function update(User $user, FeeStructure $feeStructure): bool
    {
        return $user->hasPermissionTo(FeeStructurePermissions::EDIT_FEE_STRUCTURES->value);
    }

    public function delete(User $user, FeeStructure $feeStructure): bool
    {
        return $user->hasPermissionTo(FeeStructurePermissions::DELETE_FEE_STRUCTURES->value);
    }

    public function restore(User $user, FeeStructure $feeStructure): bool
    {
        return $user->hasPermissionTo(FeeStructurePermissions::RESTORE_FEE_STRUCTURES->value);
    }

    public function forceDelete(User $user, FeeStructure $feeStructure): bool
    {
        return false;
    }
}
