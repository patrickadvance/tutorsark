<?php

namespace App\Modules\School\FinanceManagement\Observers;

use App\Modules\School\FinanceManagement\Models\InvoiceItem;

class InvoiceItemObserver
{
    public function created(InvoiceItem $item): void
    {
        $item->invoice->recalculateTotals();
    }

    public function updated(InvoiceItem $item): void
    {
        $item->invoice->recalculateTotals();
    }

    public function deleted(InvoiceItem $item): void
    {
        $item->invoice->recalculateTotals();
    }

    public function restored(InvoiceItem $item): void
    {
        $item->invoice->recalculateTotals();
    }
}
