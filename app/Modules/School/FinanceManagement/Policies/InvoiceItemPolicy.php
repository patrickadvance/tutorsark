<?php

namespace App\Modules\School\FinanceManagement\Policies;

use App\Models\User;
use App\Modules\School\FinanceManagement\Models\InvoiceItem;
use App\Modules\School\FinanceManagement\Permissions\InvoiceItemPermissions;

class InvoiceItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(InvoiceItemPermissions::VIEW_INVOICE_ITEMS->value);
    }

    public function view(User $user, InvoiceItem $item): bool
    {
        return $user->hasPermissionTo(InvoiceItemPermissions::VIEW_INVOICE_ITEMS->value);
    }

    public function discount(User $user, InvoiceItem $item): bool
    {
        return $user->hasPermissionTo(InvoiceItemPermissions::DISCOUNT_INVOICE_ITEM->value);
    }

    public function waive(User $user, InvoiceItem $item): bool
    {
        return $user->hasPermissionTo(InvoiceItemPermissions::WAIVE_INVOICE_ITEM->value);
    }

    public function create(User $user): bool    { return false; }
    public function update(User $user, InvoiceItem $item): bool    { return false; }
    public function delete(User $user, InvoiceItem $item): bool    { return false; }
    public function restore(User $user, InvoiceItem $item): bool   { return false; }
    public function forceDelete(User $user, InvoiceItem $item): bool { return false; }
}
