<?php

namespace App\Modules\School\FeesManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\FeesManagement\Models\FeeRefund;

class FeeRefundPolicy
{
    public function viewAny(User $user): bool   { return $user->hasPermissionTo(PermissionEnum::VIEW_FINANCES->value); }
    public function view(User $user, FeeRefund $feeRefund): bool { return $user->hasPermissionTo(PermissionEnum::VIEW_FINANCES->value); }
    public function create(User $user): bool    { return $user->hasPermissionTo(PermissionEnum::MANAGE_REFUNDS->value); }
    public function approve(User $user, FeeRefund $feeRefund): bool  { return $user->hasPermissionTo(PermissionEnum::MANAGE_REFUNDS->value); }
    public function reject(User $user, FeeRefund $feeRefund): bool   { return $user->hasPermissionTo(PermissionEnum::MANAGE_REFUNDS->value); }
    public function process(User $user, FeeRefund $feeRefund): bool  { return $user->hasPermissionTo(PermissionEnum::MANAGE_REFUNDS->value); }
    public function delete(User $user, FeeRefund $feeRefund): bool   { return $feeRefund->isPending() && $user->hasPermissionTo(PermissionEnum::MANAGE_REFUNDS->value); }
    public function restore(User $user, FeeRefund $feeRefund): bool  { return false; }
    public function forceDelete(User $user, FeeRefund $feeRefund): bool { return false; }
}
