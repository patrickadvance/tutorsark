<?php

namespace App\Modules\School\FeesManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\FeesManagement\Enums\FeeRefundStatus;
use App\Modules\School\FeesManagement\Http\Requests\ProcessFeeRefundRequest;
use App\Modules\School\FeesManagement\Http\Requests\RejectFeeRefundRequest;
use App\Modules\School\FeesManagement\Http\Requests\StoreFeeRefundRequest;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\FeesManagement\Models\FeeRefund;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FeeRefundController extends Controller
{
    use AuthorizesRequests;

    /**
     * Request a refund for an overpaid invoice.
     */
    public function store(StoreFeeRefundRequest $request, FeeInvoice $feeInvoice): RedirectResponse
    {
        $this->authorize('create', FeeRefund::class);

        $feeInvoice->load('studentFees', 'payments', 'refunds');

        $overpaid = (float) $feeInvoice->overpaidAmount;

        if ($overpaid <= 0) {
            return redirect()->back()->withErrors(['amount' => 'This invoice has no overpaid amount to refund.']);
        }

        // Deduct already-pending refunds so multiple simultaneous requests cannot
        // collectively exceed the true overpaid amount (double-dipping prevention).
        $pendingTotal = (float) $feeInvoice->refunds
            ->where('status', FeeRefundStatus::PENDING->value)
            ->sum('amount');

        $available = max(0.0, $overpaid - $pendingTotal);

        if ($available <= 0) {
            return redirect()->back()->withErrors(['amount' => 'This invoice has no available amount to refund (a refund request is already pending).']);
        }

        if ((float) $request->validated('amount') > $available) {
            return redirect()->back()->withErrors(['amount' => "Refund amount cannot exceed the available amount of {$available}."]);
        }

        $feeInvoice->refunds()->create([
            'user_id'         => $feeInvoice->user_id,
            'amount'          => $request->validated('amount'),
            'reason'          => $request->validated('reason'),
            'status'          => FeeRefundStatus::PENDING,
            'bank_account_id' => $request->validated('bank_account_id'),
            'requested_by'    => $request->user()->id,
            'notes'           => $request->validated('notes'),
        ]);

        return redirect()->back()->with('success', 'Refund request submitted and awaiting approval.');
    }

    /**
     * Approve a pending refund.
     */
    public function approve(Request $request, FeeInvoice $feeInvoice, FeeRefund $feeRefund): RedirectResponse
    {
        $this->authorize('approve', $feeRefund);

        if (! $feeRefund->isPending()) {
            return redirect()->back()->withErrors(['refund' => 'Only pending refunds can be approved.']);
        }

        $feeRefund->changeStatus(FeeRefundStatus::APPROVED, $request->user());

        // Approving deducts the refund amount from totalPaid, which may lower the status.
        $feeInvoice->syncStatus();

        return redirect()->back()->with('success', 'Refund approved.');
    }

    /**
     * Reject a pending refund.
     */
    public function reject(RejectFeeRefundRequest $request, FeeInvoice $feeInvoice, FeeRefund $feeRefund): RedirectResponse
    {
        $this->authorize('reject', $feeRefund);

        if (! $feeRefund->isPending()) {
            return redirect()->back()->withErrors(['refund' => 'Only pending refunds can be rejected.']);
        }

        $feeRefund->changeStatus(FeeRefundStatus::REJECTED, $request->user(), $request->validated('rejection_reason'));

        return redirect()->back()->with('success', 'Refund rejected.');
    }

    /**
     * Mark an approved refund as processed (money has been sent).
     */
    public function process(ProcessFeeRefundRequest $request, FeeInvoice $feeInvoice, FeeRefund $feeRefund): RedirectResponse
    {
        $this->authorize('process', $feeRefund);

        if (! $feeRefund->isApproved()) {
            return redirect()->back()->withErrors(['refund' => 'Only approved refunds can be marked as processed.']);
        }

        $feeRefund->update([
            'transfer_reference' => $request->validated('transfer_reference'),
            'transfer_bank_id'   => $request->validated('transfer_bank_id'),
        ]);

        $feeRefund->changeStatus(FeeRefundStatus::PROCESSED, $request->user());

        return redirect()->back()->with('success', 'Refund marked as processed.');
    }
}
