<?php

namespace App\Modules\School\FinanceManagement\Policies;

use App\Models\User;
use App\Modules\School\FinanceManagement\Models\Invoice;
use App\Modules\School\FinanceManagement\Permissions\InvoicePermissions;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(InvoicePermissions::VIEW_INVOICES->value);
    }

    /**
     * Resource-level check: holding invoices.view is not enough on its own; pupils and
     * parents may only open their own invoices or their children's.
     */
    public function view(User $user, Invoice $invoice): bool
    {
        if (! $user->hasPermissionTo(InvoicePermissions::VIEW_INVOICES->value)) {
            return false;
        }

        $visibleUserIds = Invoice::visibleUserIdsFor($user);

        return $visibleUserIds === null || in_array($invoice->user_id, $visibleUserIds, true);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(InvoicePermissions::CREATE_INVOICES->value);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->hasPermissionTo(InvoicePermissions::EDIT_INVOICES->value);
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $user->hasPermissionTo(InvoicePermissions::CANCEL_INVOICES->value);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function restore(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function forceDelete(User $user, Invoice $invoice): bool
    {
        return false;
    }
}
