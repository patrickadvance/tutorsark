<?php

namespace App\Modules\School\TransportManagement\Policies;

use App\Models\User;
use App\Modules\School\TransportManagement\Models\TransportInvoice;
use App\Modules\School\TransportManagement\Permissions\TransportInvoicePermissions;

class TransportInvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(TransportInvoicePermissions::VIEW_TRANSPORT_INVOICES->value);
    }

    public function view(User $user, TransportInvoice $invoice): bool
    {
        return $user->can(TransportInvoicePermissions::VIEW_TRANSPORT_INVOICES->value);
    }
}
