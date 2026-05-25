<?php

namespace App\Modules\School\PaymentManagement\Policies;

use App\Models\User;
use App\Modules\School\PaymentManagement\Models\InvoiceRefund;
use App\Modules\School\PaymentManagement\Permissions\InvoiceRefundPermissions;

class InvoiceRefundPolicy
{
    public function viewAny(User $user): bool   { return $user->hasPermissionTo(InvoiceRefundPermissions::VIEW_INVOICE_REFUNDS->value); }
    public function view(User $user, InvoiceRefund $refund): bool { return $user->hasPermissionTo(InvoiceRefundPermissions::VIEW_INVOICE_REFUNDS->value); }
    public function create(User $user): bool    { return $user->hasPermissionTo(InvoiceRefundPermissions::CREATE_INVOICE_REFUNDS->value); }
    public function approve(User $user, InvoiceRefund $refund): bool  { return $user->hasPermissionTo(InvoiceRefundPermissions::APPROVE_INVOICE_REFUNDS->value); }
    public function reject(User $user, InvoiceRefund $refund): bool   { return $user->hasPermissionTo(InvoiceRefundPermissions::REJECT_INVOICE_REFUNDS->value); }
    public function process(User $user, InvoiceRefund $refund): bool  { return $user->hasPermissionTo(InvoiceRefundPermissions::PROCESS_INVOICE_REFUNDS->value); }
    public function delete(User $user, InvoiceRefund $refund): bool   { return $refund->isPending() && $user->hasPermissionTo(InvoiceRefundPermissions::DELETE_INVOICE_REFUNDS->value); }
    public function restore(User $user, InvoiceRefund $refund): bool  { return false; }
    public function forceDelete(User $user, InvoiceRefund $refund): bool { return false; }
}
