<?php

namespace App\Modules\School\FinanceManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\FinanceManagement\Models\Invoice;
use App\Modules\School\FinanceManagement\Models\InvoiceItem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InvoiceItemController extends Controller
{
    use AuthorizesRequests;

    /**
     * Apply (or update) a discount on an invoice line item.
     */
    public function discount(Request $request, Invoice $invoice, InvoiceItem $invoiceItem): RedirectResponse
    {
        $this->authorize('discount', $invoiceItem);

        $validated = $request->validate([
            'discount_amount' => [
                'required',
                'numeric',
                'min:0',
                "max:{$invoiceItem->total_amount}",
            ],
            'discount_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoiceItem->update([
            'discount_amount' => $validated['discount_amount'],
            'discount_reason' => $validated['discount_reason'] ?? null,
            'discount_by'     => $request->user()->id,
            'discount_at'     => now(),
        ]);

        // Observer triggers recalculateTotals on the parent invoice.

        return redirect()->back()->with('success', 'Discount applied successfully.');
    }

    /**
     * Toggle the waived state of an invoice line item.
     */
    public function waive(Request $request, Invoice $invoice, InvoiceItem $invoiceItem): RedirectResponse
    {
        $this->authorize('waive', $invoiceItem);

        if ($invoiceItem->is_waived) {
            $invoiceItem->update([
                'is_waived'   => false,
                'waive_reason' => null,
                'waived_by'   => null,
                'waived_at'   => null,
            ]);

            return redirect()->back()->with('success', 'Waiver removed.');
        }

        $validated = $request->validate([
            'waive_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoiceItem->update([
            'is_waived'    => true,
            'waive_reason' => $validated['waive_reason'] ?? null,
            'waived_by'    => $request->user()->id,
            'waived_at'    => now(),
        ]);

        return redirect()->back()->with('success', 'Fee line item marked as waived.');
    }
}
