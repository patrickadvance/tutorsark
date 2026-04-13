<?php

namespace App\Modules\School\FeesManagement\Policies;

use App\Modules\School\FeesManagement\Permissions\FeeInvoicePermissions;
use App\Models\User;
use App\Modules\School\FeesManagement\Models\FeeInvoice;

class FeeInvoicePolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo(FeeInvoicePermissions::VIEW_FEE_INVOICES->value); }
    public function view(User $user, FeeInvoice $feeInvoice): bool { return $user->hasPermissionTo(FeeInvoicePermissions::VIEW_FEE_INVOICES->value); }
    public function create(User $user): bool { return $user->hasPermissionTo(FeeInvoicePermissions::CREATE_FEE_INVOICES->value); }
    public function update(User $user, FeeInvoice $feeInvoice): bool { return $user->hasPermissionTo(FeeInvoicePermissions::EDIT_FEE_INVOICES->value); }
    public function delete(User $user, FeeInvoice $feeInvoice): bool { return false; }
    public function restore(User $user, FeeInvoice $feeInvoice): bool { return false; }
    public function forceDelete(User $user, FeeInvoice $feeInvoice): bool { return false; }
}
