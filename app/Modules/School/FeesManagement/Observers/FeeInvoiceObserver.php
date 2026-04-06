<?php

namespace App\Modules\School\FeesManagement\Observers;

use App\Modules\School\FeesManagement\Models\FeeInvoice;

class FeeInvoiceObserver
{
    /**
     * Assign a human-readable invoice number before saving a new invoice.
     *
     * Format: INV/{YEAR}/{5-digit sequence per school per year}
     * Example: INV/2026/00001
     *
     * The sequence is scoped to (school_id, year) so each school starts fresh
     * each calendar year starting from 00001.
     */
    public function creating(FeeInvoice $invoice): void
    {
        $year = now()->year;

        $sequence = FeeInvoice::withTrashed()
            ->where('school_id', $invoice->school_id)
            ->whereYear('created_at', $year)
            ->whereNotNull('invoice_number')
            ->count() + 1;

        $invoice->invoice_number = sprintf('INV/%d/%05d', $year, $sequence);
    }
}
