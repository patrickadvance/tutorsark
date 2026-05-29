<?php

namespace App\Modules\School\FinanceManagement\Observers;

use App\Modules\School\FinanceManagement\Models\Invoice;
use App\Modules\School\FinanceManagement\Models\InvoiceRefund;

/**
 * Keeps the parent invoice's balance and status in sync whenever a refund's
 * status changes — regardless of which layer (controller, job, console, admin)
 * made the change.
 *
 * Statuses that affect the net-paid calculation and therefore the balance:
 *   PENDING   → APPROVED  (refund now deducted from net paid)
 *   APPROVED  → PROCESSED (no balance change, but status column is refreshed)
 *   PENDING   → REJECTED  (deduction removed — balance may decrease)
 *   APPROVED  → REJECTED  (deduction removed — balance may increase)
 */
class InvoiceRefundObserver
{
    /**
     * Fires after HasStatusTracking::changeStatus() persists the new status.
     * We fetch the invoice fresh from the DB so syncStatus() always works
     * against current data, never a stale in-memory snapshot.
     */
    public function updated(InvoiceRefund $refund): void
    {
        if (! $refund->wasChanged('status')) {
            return;
        }

        $invoice = Invoice::find($refund->invoice_id);
        $invoice?->syncStatus();
    }
}
