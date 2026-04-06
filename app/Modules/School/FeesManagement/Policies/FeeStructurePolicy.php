<?php

namespace App\Modules\School\FeesManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\FeesManagement\Models\FeeStructure;

class FeeStructurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_FINANCES->value);
    }

    public function view(User $user, FeeStructure $feeStructure): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_FINANCES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::MANAGE_FEE_STRUCTURE->value);
    }

    public function update(User $user, FeeStructure $feeStructure): bool
    {
        return $user->hasPermissionTo(PermissionEnum::MANAGE_FEE_STRUCTURE->value);
    }

    public function delete(User $user, FeeStructure $feeStructure): bool
    {
        return $user->hasPermissionTo(PermissionEnum::MANAGE_FEE_STRUCTURE->value);
    }

    public function restore(User $user, FeeStructure $feeStructure): bool
    {
        return $user->hasPermissionTo(PermissionEnum::MANAGE_FEE_STRUCTURE->value);
    }

    public function forceDelete(User $user, FeeStructure $feeStructure): bool
    {
        return false;
    }
}
