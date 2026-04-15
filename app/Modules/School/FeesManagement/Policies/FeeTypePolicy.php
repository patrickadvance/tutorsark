<?php

namespace App\Modules\School\FeesManagement\Policies;

use App\Modules\School\FeesManagement\Permissions\FeeTypePermissions;
use App\Models\User;
use App\Modules\School\FeesManagement\Models\FeeType;

class FeeTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(FeeTypePermissions::VIEW_FEE_TYPES->value);
    }

    public function view(User $user, FeeType $feeType): bool
    {
        return $user->hasPermissionTo(FeeTypePermissions::VIEW_FEE_TYPES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(FeeTypePermissions::CREATE_FEE_TYPES->value);
    }

    public function update(User $user, FeeType $feeType): bool
    {
        return ! $feeType->isSystem()
            && $user->hasPermissionTo(FeeTypePermissions::EDIT_FEE_TYPES->value);
    }

    public function delete(User $user, FeeType $feeType): bool
    {
        return ! $feeType->isSystem()
            && $user->hasPermissionTo(FeeTypePermissions::DELETE_FEE_TYPES->value);
    }

    public function restore(User $user, FeeType $feeType): bool
    {
        return ! $feeType->isSystem()
            && $user->hasPermissionTo(FeeTypePermissions::RESTORE_FEE_TYPES->value);
    }

    public function forceDelete(User $user, FeeType $feeType): bool
    {
        return false;
    }
}
