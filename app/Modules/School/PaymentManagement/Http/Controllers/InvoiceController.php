<?php

namespace App\Modules\School\PaymentManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Enums\PortalEnum;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Modules\School\PaymentManagement\Enums\RefundStatus;
use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use App\Modules\School\PaymentManagement\Enums\InvoiceStatus;
use App\Modules\School\PaymentManagement\Enums\InvoiceType;
use App\Modules\School\PaymentManagement\Enums\PaymentStatus;
use App\Modules\School\PaymentManagement\Http\Requests\StoreFeePaymentRequest;
use App\Modules\School\PaymentManagement\Models\Invoice;
use App\Modules\School\PaymentManagement\Models\Payment;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\Guardian;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Invoice::class);

        $query = Invoice::with(['user', 'academicSession', 'term'])
            ->withSum(
                ['payments as total_paid' => fn ($q) => $q->where('status', PaymentStatus::Confirmed->value)],
                'amount',
            );

        // Scope by active portal: students see only their own invoices,
        // guardians see their wards' invoices.
        $activePortal = $request->attributes->get('active_portal');
        if ($activePortal === PortalEnum::STUDENT) {
            $query->where('user_id', $request->user()->id);
        } elseif ($activePortal === PortalEnum::GUARDIAN) {
            $wardIds = Guardian::where('guardian_id', $request->user()->id)->pluck('student_id');
            $query->whereIn('user_id', $wardIds);
        }

        if ($request->filled('search')) {
            $query->whereHas('user', fn ($q) =>
                $q->where('name', 'like', '%' . $request->search . '%')
            );
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('academic_session') && $request->academic_session !== 'all') {
            $query->where('academic_session_id', $request->academic_session);
        }

        if ($request->filled('term') && $request->term !== 'all') {
            $query->where('term_id', $request->term);
        }

        $invoices = $query->orderByDesc('created_at')->paginate(25)->withQueryString()
            ->through(fn ($inv) => [
                'uuid'             => $inv->uuid,
                'invoice_number'   => $inv->invoice_number,
                'type'             => $inv->type->value,
                'type_label'       => $inv->type->label(),
                'status'           => $inv->status->value,
                'status_label'     => $inv->status->label(),
                'due_date'         => $inv->due_date?->toDateString(),
                'total'            => $inv->total,
                'balance'          => $inv->balance,
                'created_at'       => $inv->created_at?->toDateString(),
                'user'             => $inv->user
                    ? ['id' => $inv->user->id, 'name' => $inv->user->name]
                    : null,
                'academic_session' => $inv->academicSession
                    ? ['id' => $inv->academicSession->id, 'name' => $inv->academicSession->name]
                    : null,
                'term'             => $inv->term
                    ? ['id' => $inv->term->id, 'name' => $inv->term->name]
                    : null,
            ]);

        return Inertia::render('school/modules/payment-management/invoices/Index', [
            'invoices'         => $invoices,
            'filters'          => $request->only(['search', 'type', 'status', 'academic_session', 'term']),
            'academicSessions' => AcademicSession::orderByDesc('year')->get(['id', 'name']),
            'terms'            => Term::orderBy('position')->get(['id', 'name', 'academic_session_id']),
            'invoiceTypes'     => InvoiceType::options(),
            'statuses'         => InvoiceStatus::options(),
        ]);
    }

    public function show(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        $invoice->load([
            'user',
            'academicSession',
            'term',
            'invoiceItems.discountBy',
            'invoiceItems.waivedBy',
            'payments.recordedBy',
            'refunds.requestedBy',
            'refunds.statusChangedBy',
            'refunds.statusChanges.changedBy',
            'refunds.bankAccount',
            'refunds.transferBank',
        ]);

        $items = $invoice->invoiceItems->map(fn ($item) => [
            'uuid'            => $item->uuid,
            'title'           => $item->title,
            'category'        => $item->category->value,
            'category_label'  => $item->category->label(),
            'quantity'        => $item->quantity,
            'unit_amount'     => $item->unit_amount,
            'total_amount'    => $item->total_amount,
            'discount_amount' => $item->discount_amount,
            'discount_reason' => $item->discount_reason,
            'discount_by'     => $item->discountBy?->name,
            'net_amount'      => $item->is_waived ? '0.00' : (string) max(0, (float) $item->total_amount - (float) $item->discount_amount),
            'is_waived'       => $item->is_waived,
            'waive_reason'    => $item->waive_reason,
            'waived_by'       => $item->waivedBy?->name,
        ]);

        $payments = $invoice->payments->map(fn ($p) => [
            'uuid'             => $p->uuid,
            'amount'           => $p->amount,
            'channel'          => $p->channel->value,
            'channel_label'    => $p->channel->label(),
            'paid_at'          => $p->paid_at->toDateString(),
            'receipt_number'   => $p->receipt_number,
            'reference_number' => $p->reference_number,
            'recorded_by'      => $p->recordedBy?->name,
            'notes'            => $p->notes,
            'status'           => $p->status->value,
            'status_label'     => $p->status->label(),
        ]);

        $refunds = $invoice->refunds->map(fn ($r) => [
                'uuid'              => $r->uuid,
                'amount'            => $r->amount,
                'reason'            => $r->reason,
                'status'            => $r->status->value,
                'status_label'      => $r->status->label(),
                'status_changed_by' => $r->statusChangedBy?->name,
                'status_at'         => $r->status_at?->toDateString(),
                'rejection_reason'  => $r->isRejected()
                    ? $r->statusChanges->firstWhere('to_status', RefundStatus::REJECTED->value)?->reason
                    : null,
                'bank_account'      => $r->bankAccount ? [
                    'bank_name'      => $r->bankAccount->bank_name,
                    'account_number' => $r->bankAccount->account_number,
                    'account_name'   => $r->bankAccount->account_name,
                ] : null,
                'requested_by'   => $r->requestedBy?->name,
                'created_at'     => $r->created_at->toDateString(),
                'transfer_reference' => $r->transfer_reference,
                'transfer_bank'  => $r->transferBank ? [
                    'bank_name'      => $r->transferBank->bank_name,
                    'account_name'   => $r->transferBank->account_name,
                    'account_number' => $r->transferBank->account_number,
                ] : null,
                'notes'          => $r->notes,
                'status_history' => $r->statusChanges->map(fn ($sc) => [
                    'from'       => $sc->from_status,
                    'to'         => $sc->to_status,
                    'changed_by' => $sc->changedBy?->name,
                    'reason'     => $sc->reason,
                    'changed_at' => $sc->changed_at?->toDateString(),
                ])->all(),
            ])->all();

        // Gross confirmed amount (PHP 8.1 backed enums are objects; Collection ->where()
        // compares them via == which is always false against a plain string — must use filter()).
        $totalPaid = $invoice->payments
            ->filter(fn ($p) => $p->status === PaymentStatus::Confirmed)
            ->sum(fn ($p) => (float) $p->amount);

        // Total value of approved + processed refunds (deducted from net paid in syncStatus).
        $totalRefunded = $invoice->refunds
            ->filter(fn ($r) => in_array($r->status->value, ['approved', 'processed']))
            ->sum(fn ($r) => (float) $r->amount);

        // Gross overpayment (before any refunds are considered).
        $grossOverpaid = max(0.0, $totalPaid - (float) $invoice->total);

        // Net remaining overpayment after settled (approved/processed) refunds.
        $netOverpaid = max(0.0, $grossOverpaid - $totalRefunded);

        // Pending refund requests already "reserved" — cannot be double-requested.
        $pendingRefundsSum = $invoice->refunds
            ->filter(fn ($r) => $r->status->value === 'pending')
            ->sum(fn ($r) => (float) $r->amount);

        // True ceiling the UI and backend must enforce for new refund requests.
        $availableForRefund = max(0.0, $netOverpaid - $pendingRefundsSum);

        $canRecordPayment = request()->user()->can('create', Payment::class);

        $schoolBankAccounts = BankAccount::query()
            ->where('owner_type', MorphAlias::School->value)
            ->where('owner_id', tenant('id'))
            ->where('is_active', true)
            ->get(['id', 'bank_name', 'account_number', 'account_name'])
            ->map(fn ($a) => [
                'id'    => $a->id,
                'label' => "{$a->bank_name} — {$a->account_number} ({$a->account_name})",
            ]);

        $userBankAccounts = BankAccount::query()
            ->where('owner_type', MorphAlias::User->value)
            ->where('owner_id', $invoice->user_id)
            ->where('is_active', true)
            ->get(['id', 'bank_name', 'account_number', 'account_name'])
            ->map(fn ($a) => [
                'id'    => $a->id,
                'label' => "{$a->bank_name} — {$a->account_number} ({$a->account_name})",
            ]);

        return Inertia::render('school/modules/payment-management/invoices/Show', [
            'invoice' => [
                'uuid'            => $invoice->uuid,
                'invoice_number'  => $invoice->invoice_number,
                'type'            => $invoice->type->value,
                'type_label'      => $invoice->type->label(),
                'type_badge'      => $invoice->type->badgeVariant(),
                'status'          => $invoice->status->value,
                'status_label'    => $invoice->status->label(),
                'status_badge'    => $invoice->status->badgeVariant(),
                'due_date'        => $invoice->due_date?->toDateString(),
                'notes'           => $invoice->notes,
                'created_at'      => $invoice->created_at->toDateString(),
                'is_school_fee'   => $invoice->isSchoolFee(),
                'subtotal'        => $invoice->subtotal,
                'discount_total'  => $invoice->discount_total,
                'total'               => $invoice->total,
                'total_paid'          => (string) $totalPaid,
                'total_refunded'      => (string) $totalRefunded,
                'balance'             => $invoice->balance,
                // Gross amount overpaid (total confirmed − invoice total, before any refunds).
                'overpaid_amount'     => (string) $grossOverpaid,
                // How much of that overpayment is still left to refund (gross − settled refunds).
                'refund_balance'      => (string) $netOverpaid,
                // Hard ceiling for new refund requests (left to refund − pending requests).
                'available_for_refund'=> (string) $availableForRefund,
                'pending_refund_total'=> (string) $pendingRefundsSum,
                'student'         => $invoice->user ? [
                    'id'   => $invoice->user->id,
                    'name' => $invoice->user->name,
                ] : null,
                'session' => $invoice->academicSession ? [
                    'id'   => $invoice->academicSession->id,
                    'name' => $invoice->academicSession->name,
                ] : null,
                'term' => $invoice->term ? [
                    'id'   => $invoice->term->id,
                    'name' => $invoice->term->name,
                ] : null,
            ],
            'items'             => $items,
            'payments'          => $payments,
            'refunds'           => $refunds,
            'bankAccounts'      => $schoolBankAccounts,
            'userBankAccounts'  => $userBankAccounts,
            'paymentMethods'    => collect(PaymentMethod::cases())->map(fn ($m) => ['value' => $m->value, 'label' => $m->label()]),
            'canRecordPayment'  => $canRecordPayment,
            'canDiscount'       => request()->user()->can('invoice-items.discount'),
            'canWaive'          => request()->user()->can('invoice-items.waive'),
        ]);
    }

    /**
     * Record a new payment against an invoice.
     */
    public function storePayment(StoreFeePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('create', Payment::class);

        if ($invoice->isCancelled()) {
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
}
