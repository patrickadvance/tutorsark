<?php

namespace App\Modules\School\FinanceManagement\Observers;

use App\Modules\School\FinanceManagement\Enums\InvoiceType;
use App\Modules\School\FinanceManagement\Models\Invoice;
use Illuminate\Support\Facades\DB;

class InvoiceObserver
{
    /**
     * Auto-assign invoice_number before inserting a new invoice.
     *
     * Each invoice type gets its own sequential counter scoped to the school
     * and calendar year.
     *
     * Formats:
     *   SCHOOL_FEE → INV/2026/00042
     *   EXAM       → EXM/2026/00001
     *   MANUAL     → MAN/2026/00001
     */
    public function creating(Invoice $invoice): void
    {
        $prefix = match ($invoice->type) {
            InvoiceType::SCHOOL_FEE => 'INV',
            InvoiceType::EXAM => 'EXM',
            InvoiceType::MANUAL => 'MAN',
            default => null,
        };

        if ($prefix === null) {
            return;
        }

        $year = now()->year;

        DB::transaction(function () use ($invoice, $prefix, $year): void {
            $sequence = Invoice::withTrashed()
                ->where('school_id', $invoice->school_id)
                ->where('type', $invoice->type->value)
                ->whereYear('created_at', $year)
                ->whereNotNull('invoice_number')
                ->lockForUpdate()
                ->pluck('id')->count() + 1;

            $invoice->invoice_number = sprintf('%s/%d/%05d', $prefix, $year, $sequence);
        });
    }
}
