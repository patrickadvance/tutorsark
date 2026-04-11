<?php

namespace App\Modules\School\FeesManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\FeesManagement\Http\Requests\StoreFeePaymentRequest;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\FeesManagement\Models\FeePayment;
use App\Modules\School\FeesManagement\Enums\FeeInvoiceStatus;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class FeePaymentController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreFeePaymentRequest $request, FeeInvoice $feeInvoice): RedirectResponse
    {
        $this->authorize('create', FeePayment::class);

        if ($feeInvoice->status === FeeInvoiceStatus::CANCELLED) {
            return redirect()->back()->withErrors(['amount' => 'Cannot record a payment for a cancelled invoice.']);
        }

        $feeInvoice->payments()->create([
            'user_id'          => $feeInvoice->user_id,
            'amount'           => $request->validated('amount'),
            'payment_method'   => $request->validated('payment_method'),
            'payment_date'     => $request->validated('payment_date'),
            'bank_account_id'  => $request->validated('bank_account_id'),
            'receipt_number'   => $request->validated('receipt_number'),
            'reference_number' => $request->validated('reference_number'),
            'notes'            => $request->validated('notes'),
            'recorded_by'      => $request->user()->id,
        ]);

        $this->recalculateStatus($feeInvoice);

        return redirect()->back()->with('success', 'Payment recorded successfully.');
    }

    private function recalculateStatus(FeeInvoice $feeInvoice): void
    {
        $feeInvoice->syncStatus();
    }
}
