<?php

namespace App\Modules\School\FeesManagement\Policies;

use App\Modules\School\FeesManagement\Permissions\FeeRefundPermissions;
use App\Models\User;
use App\Modules\School\FeesManagement\Models\FeeRefund;

class FeeRefundPolicy
{
    public function viewAny(User $user): bool   { return $user->hasPermissionTo(FeeRefundPermissions::VIEW_FEE_REFUNDS->value); }
    public function view(User $user, FeeRefund $feeRefund): bool { return $user->hasPermissionTo(FeeRefundPermissions::VIEW_FEE_REFUNDS->value); }
    public function create(User $user): bool    { return $user->hasPermissionTo(FeeRefundPermissions::CREATE_FEE_REFUNDS->value); }
    public function approve(User $user, FeeRefund $feeRefund): bool  { return $user->hasPermissionTo(FeeRefundPermissions::APPROVE_FEE_REFUNDS->value); }
    public function reject(User $user, FeeRefund $feeRefund): bool   { return $user->hasPermissionTo(FeeRefundPermissions::REJECT_FEE_REFUNDS->value); }
    public function process(User $user, FeeRefund $feeRefund): bool  { return $user->hasPermissionTo(FeeRefundPermissions::PROCESS_FEE_REFUNDS->value); }
    public function delete(User $user, FeeRefund $feeRefund): bool   { return $feeRefund->isPending() && $user->hasPermissionTo(FeeRefundPermissions::DELETE_FEE_REFUNDS->value); }
    public function restore(User $user, FeeRefund $feeRefund): bool  { return false; }
    public function forceDelete(User $user, FeeRefund $feeRefund): bool { return false; }
}
