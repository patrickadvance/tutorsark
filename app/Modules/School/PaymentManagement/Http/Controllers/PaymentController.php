<?php

namespace App\Modules\School\PaymentManagement\Http\Controllers;

use App\Modules\School\PaymentManagement\Enums\PayableType;
use App\Http\Controllers\Controller;
use App\Modules\School\PaymentManagement\Enums\InvoiceStatus;
use App\Modules\School\PaymentManagement\Enums\PaymentStatus;
use App\Modules\School\PaymentManagement\Http\Requests\ConfirmPaymentRequest;
use App\Modules\School\PaymentManagement\Http\Requests\StoreFeePaymentRequest;
use App\Modules\School\PaymentManagement\Models\Invoice;
use App\Modules\School\PaymentManagement\Models\Payment;
use App\Notifications\PaymentConfirmedNotification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    use AuthorizesRequests;

    /**
     * List all payments for the school.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Payment::class);

        $query = Payment::with(['user', 'payable', 'bankAccount', 'recordedBy'])
            ->orderByDesc('paid_at')
            ->orderByDesc('created_at');

        if ($request->filled('search')) {
            $query->whereHas('user', fn ($q) =>
                $q->where('name', 'like', '%' . $request->search . '%')
            );
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('from')) {
            $query->whereDate('paid_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('paid_at', '<=', $request->to);
        }

        $payments = $query->paginate(20)->withQueryString();

        return Inertia::render('school/modules/fees-management/payments/Index', [
            'payments' => $payments->through(fn ($p) => [
                'uuid'               => $p->uuid,
                'amount'             => $p->amount,
                'channel'            => $p->channel->value,
                'channel_label'      => $p->channel->label(),
                'paid_at'            => $p->paid_at->format('d M Y, g:i A'),
                'receipt_number'     => $p->receipt_number,
                'reference_number'   => $p->reference_number,
                'notes'              => $p->notes,
                'status'             => $p->status->value,
                'status_label'       => $p->status->label(),
                'badge_variant'      => $p->status->badgeVariant(),
                'student'            => $p->user ? ['name' => $p->user->name] : null,
                'payable_type'       => $p->payable_type ? PayableType::fromMorphClass($p->payable_type)?->value : null,
                'payable_type_label' => $p->payable_type ? PayableType::fromMorphClass($p->payable_type)?->label() : null,
                'payable_type_badge' => $p->payable_type ? PayableType::fromMorphClass($p->payable_type)?->badgeVariant() : null,
                'payable_reference'  => $p->payable?->invoice_number ?? $p->payable?->reference_number ?? null,
                'invoice_uuid'       => $p->payable?->uuid,
                'recorded_by'        => $p->recordedBy?->name,
            ]),
            'filters'  => $request->only('search', 'status', 'from', 'to'),
            'statuses' => PaymentStatus::options(),
        ]);
    }

    /**
     * Show a single payment's details.
     */
    public function show(Payment $payment): Response
    {
        $this->authorize('view', $payment);

        $payment->load([
            'user',
            'payable',
            'bankAccount',
            'recordedBy',
            'statusChangedBy',
            'statusChanges.changedBy',
        ]);

        if ($payment->payable instanceof Invoice) {
            $payment->payable->load(['term', 'academicSession']);
        }

        $invoice = $payment->payable;

        return Inertia::render('school/modules/fees-management/payments/Show', [
            'payment' => [
                'uuid'               => $payment->uuid,
                'amount'             => $payment->amount,
                'channel'            => $payment->channel->value,
                'channel_label'      => $payment->channel->label(),
                'paid_at'            => $payment->paid_at->format('d M Y, g:i A'),
                'receipt_number'     => $payment->receipt_number,
                'reference_number'   => $payment->reference_number,
                'notes'              => $payment->notes,
                'status'             => $payment->status->value,
                'status_label'       => $payment->status->label(),
                'badge_variant'      => $payment->status->badgeVariant(),
                'status_at'          => $payment->status_at?->format('d M Y, g:ia'),
                'status_changed_by'  => $payment->statusChangedBy?->name,
                'payable_type'       => $payment->payable_type ? PayableType::fromMorphClass($payment->payable_type)?->value : null,
                'payable_type_label' => $payment->payable_type ? PayableType::fromMorphClass($payment->payable_type)?->label() : null,
                'payable_type_desc'  => $payment->payable_type ? PayableType::fromMorphClass($payment->payable_type)?->description() : null,
                'payable_type_badge' => $payment->payable_type ? PayableType::fromMorphClass($payment->payable_type)?->badgeVariant() : null,
                'payable_reference'  => $payment->payable?->invoice_number ?? $payment->payable?->reference_number ?? null,
                'student'            => $payment->user ? [
                    'id'   => $payment->user->id,
                    'name' => $payment->user->name,
                ] : null,
                'bank_account'       => $payment->bankAccount ? [
                    'bank_name'      => $payment->bankAccount->bank_name,
                    'account_number' => $payment->bankAccount->account_number,
                    'account_name'   => $payment->bankAccount->account_name,
                ] : null,
                'recorded_by'        => $payment->recordedBy?->name,
                'created_at'         => $payment->created_at->format('d M Y, g:ia'),
                'status_history'     => $payment->statusChanges->map(fn ($sc) => [
                    'from'          => $sc->from_status,
                    'to'            => $sc->to_status,
                    'badge_variant' => PaymentStatus::tryFrom($sc->to_status)?->badgeVariant() ?? 'outline',
                    'changed_by'    => $sc->changedBy?->name,
                    'reason'        => $sc->reason,
                    'changed_at'    => $sc->changed_at?->format('d M Y, g:ia'),
                ]),
            ],
            'invoice' => $invoice instanceof Invoice ? [
                'uuid'           => $invoice->uuid,
                'invoice_number' => $invoice->invoice_number,
                'type'           => $invoice->type->value,
                'type_label'     => $invoice->type->label(),
                'status'         => $invoice->status->value,
                'status_label'   => $invoice->status->label(),
                'session'        => $invoice->academicSession?->name,
                'term'           => $invoice->term?->name,
            ] : null,
        ]);
    }

    /**
     * Record a new payment against an invoice (pending — awaiting confirmation).
     */
    public function store(StoreFeePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('create', Payment::class);

        if ($invoice->status === InvoiceStatus::CANCELLED) {
            return redirect()->back()->withErrors(['amount' => 'Cannot record a payment for a cancelled invoice.']);
        }

        $invoice->payments()->create([
            'school_id'        => tenant('id'),
            'user_id'          => $invoice->user_id,
            'amount'           => $request->validated('amount'),
            'channel'          => $request->validated('channel'),
            'paid_at'          => $request->validated('paid_at'),
            'bank_account_id'  => $request->validated('bank_account_id'),
            'reference_number' => $request->validated('reference_number'),
            'notes'            => $request->validated('notes'),
            'recorded_by'      => $request->user()->id,
            'status'           => PaymentStatus::Pending,
            'status_at'        => now(),
        ]);

        return redirect()->back()->with('success', 'Payment recorded and is pending confirmation.');
    }

    /**
     * Confirm a pending payment, issue receipt, and update invoice status.
     */
    public function confirm(ConfirmPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $payment);

        if ($payment->status !== PaymentStatus::Pending) {
            return redirect()->back()->withErrors(['error' => 'Only pending payments can be confirmed.']);
        }

        $payment->update(['receipt_number' => $request->validated('receipt_number')]);
        $payment->changeStatus(PaymentStatus::Confirmed, $request->user());

        $payable = $payment->payable;
        if ($payable && method_exists($payable, 'syncStatus')) {
            $payable->syncStatus();
        }

        if ($payable && method_exists($payable, 'onPaymentConfirmed')) {
            $payable->onPaymentConfirmed($payment, $request->user());
        }

        $payment->user?->notify(new PaymentConfirmedNotification($payment, tenant()));

        return redirect()->route('school.payment-management.payments.show', $payment->uuid)
            ->with('success', 'Payment confirmed and receipt issued.');
    }

    /**
     * Cancel a pending payment.
     */
    public function cancel(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $payment);

        if ($payment->status !== PaymentStatus::Pending) {
            return redirect()->back()->withErrors(['error' => 'Only pending payments can be cancelled.']);
        }

        $payment->changeStatus(PaymentStatus::Cancelled, $request->user(), $request->input('reason'));

        $payable = $payment->payable;
        if ($payable && method_exists($payable, 'syncStatus')) {
            $payable->syncStatus();
        }

        return redirect()->route('school.payment-management.payments.show', $payment->uuid)
            ->with('success', 'Payment cancelled.');
    }
}
