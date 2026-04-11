<?php

namespace App\Modules\School\FeesManagement\Observers;

use App\Modules\School\FeesManagement\Models\FeeInvoice;
use Illuminate\Support\Facades\DB;

class FeeInvoiceObserver
{
    /**
     * Assign a human-readable invoice number before saving a new invoice.
     *
     * Format: INV/{YEAR}/{5-digit sequence per school per year}
     * Example: INV/2026/00001
     *
     * The sequence is scoped to (school_id, year) so each school starts fresh
     * each calendar year starting from 00001. A row-level lock prevents
     * duplicate sequence numbers under concurrent requests.
     */
    public function creating(FeeInvoice $invoice): void
    {
        $year = now()->year;

        DB::transaction(function () use ($invoice, $year): void {
            // Lock all matching rows for this school+year so concurrent
            // transactions block here instead of reading the same count.
            $sequence = FeeInvoice::withTrashed()
                ->where('school_id', $invoice->school_id)
                ->whereYear('created_at', $year)
                ->whereNotNull('invoice_number')
                ->lockForUpdate()
                ->count() + 1;

            $invoice->invoice_number = sprintf('INV/%d/%05d', $year, $sequence);
        });
    }
}
