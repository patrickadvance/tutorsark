<?php

namespace App\Modules\School\PaymentManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\PaymentManagement\Enums\RefundStatus;
use App\Modules\School\PaymentManagement\Http\Requests\ProcessInvoiceRefundRequest;
use App\Modules\School\PaymentManagement\Http\Requests\RejectInvoiceRefundRequest;
use App\Modules\School\PaymentManagement\Http\Requests\StoreInvoiceRefundRequest;
use App\Modules\School\PaymentManagement\Models\Invoice;
use App\Modules\School\PaymentManagement\Models\InvoiceRefund;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InvoiceRefundController extends Controller
{
    use AuthorizesRequests;

    /**
     * Request a refund for an overpaid invoice.
     * Works for any invoice type as long as net confirmed payments exceed the total.
     */
    public function store(StoreInvoiceRefundRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('create', InvoiceRefund::class);

        $invoice->load('payments', 'refunds');

        // Compute net paid (confirmed payments minus already-approved/processed refunds)
        $confirmed = $invoice->payments
            ->filter(fn ($p) => $p->status->value === 'confirmed')
            ->sum(fn ($p) => (float) $p->amount);

        $alreadyRefunded = $invoice->refunds
            ->filter(fn ($r) => in_array($r->status->value, ['approved', 'processed']))
            ->sum(fn ($r) => (float) $r->amount);

        $netPaid  = max(0.0, $confirmed - $alreadyRefunded);
        $overpaid = max(0.0, $netPaid - (float) $invoice->total);

        if ($overpaid <= 0) {
            return redirect()->back()->withErrors(['amount' => 'This invoice has no overpaid amount to refund.']);
        }

        // Prevent double-dipping against already-pending refund requests.
        $pendingTotal = (float) $invoice->refunds
            ->filter(fn ($r) => $r->status->value === 'pending')
            ->sum(fn ($r) => (float) $r->amount);

        $available = max(0.0, $overpaid - $pendingTotal);

        if ($available <= 0) {
            return redirect()->back()->withErrors(['amount' => 'A refund request is already pending for the full available amount.']);
        }

        if ((float) $request->validated('amount') > $available) {
            return redirect()->back()->withErrors(['amount' => "Refund amount cannot exceed the available overpayment of {$available}."]);
        }

        $invoice->refunds()->create([
            'school_id'       => tenant('id'),
            'user_id'         => $invoice->user_id,
            'amount'          => $request->validated('amount'),
            'reason'          => $request->validated('reason'),
            'status'          => RefundStatus::PENDING,
            'bank_account_id' => $request->validated('bank_account_id'),
            'requested_by'    => $request->user()->id,
            'notes'           => $request->validated('notes'),
        ]);

        return redirect()->back()->with('success', 'Refund request submitted and awaiting approval.');
    }

    /**
     * Approve a pending refund — triggers invoice balance recalculation.
     */
    public function approve(Request $request, Invoice $invoice, InvoiceRefund $invoiceRefund): RedirectResponse
    {
        $this->authorize('approve', $invoiceRefund);

        if (! $invoiceRefund->isPending()) {
            return redirect()->back()->withErrors(['refund' => 'Only pending refunds can be approved.']);
        }

        $invoiceRefund->changeStatus(RefundStatus::APPROVED, $request->user());

        $invoice->syncStatus();

        return redirect()->back()->with('success', 'Refund approved.');
    }

    /**
     * Reject a pending refund.
     */
    public function reject(RejectInvoiceRefundRequest $request, Invoice $invoice, InvoiceRefund $invoiceRefund): RedirectResponse
    {
        $this->authorize('reject', $invoiceRefund);

        if (! $invoiceRefund->isPending()) {
            return redirect()->back()->withErrors(['refund' => 'Only pending refunds can be rejected.']);
        }

        $invoiceRefund->changeStatus(RefundStatus::REJECTED, $request->user(), $request->validated('rejection_reason'));

        return redirect()->back()->with('success', 'Refund rejected.');
    }

    /**
     * Mark an approved refund as processed (money has been sent).
     */
    public function process(ProcessInvoiceRefundRequest $request, Invoice $invoice, InvoiceRefund $invoiceRefund): RedirectResponse
    {
        $this->authorize('process', $invoiceRefund);

        if (! $invoiceRefund->isApproved()) {
            return redirect()->back()->withErrors(['refund' => 'Only approved refunds can be marked as processed.']);
        }

        $invoiceRefund->update([
            'transfer_reference' => $request->validated('transfer_reference'),
            'transfer_bank_id'   => $request->validated('transfer_bank_id'),
        ]);

        $invoiceRefund->changeStatus(RefundStatus::PROCESSED, $request->user());

        // Re-sync in case the observer fires before the DB transaction commits
        // in non-standard deployment environments (queue workers, etc.).
        $invoice->syncStatus();

        return redirect()->back()->with('success', 'Refund marked as processed.');
    }
}
