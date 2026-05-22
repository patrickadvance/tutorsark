<?php

namespace App\Modules\School\FeesManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\School;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\FeesManagement\Enums\FeeInvoiceStatus;
use App\Modules\School\FeesManagement\Enums\FeeRefundStatus;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FeeInvoiceController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', FeeInvoice::class);

        $query = FeeInvoice::with([
            'user',
            'academicSession',
            'term',
            'academicStudent.academicClass.schoolClass',
        ])->withCount('studentFees')
          ->withSum('payments as total_paid', 'amount')
          ->withSum(
              ['refunds as total_refunded' => fn ($q) => $q->whereIn('status', [
                  FeeRefundStatus::APPROVED->value,
                  FeeRefundStatus::PROCESSED->value,
              ])],
              'amount'
          );

        if ($request->filled('search')) {
            $query->whereHas('user', fn ($q) =>
                $q->where('name', 'like', '%' . $request->search . '%')
            );
        }

        if ($request->filled('academic_session') && $request->academic_session !== 'all') {
            $query->where('academic_session_id', $request->academic_session);
        }

        if ($request->filled('term') && $request->term !== 'all') {
            $query->where('term_id', $request->term);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('school_class') && $request->school_class !== 'all') {
            $query->whereHas('academicStudent.academicClass', fn ($q) =>
                $q->where('school_class_id', $request->school_class)
            );
        }

        $invoices = $query->orderByDesc('created_at')->paginate(25)->withQueryString();

        // Normalise total_paid to reflect net (payments minus approved/processed refunds).
        $invoices->through(function (FeeInvoice $invoice): FeeInvoice {
            $gross    = (float) ($invoice->total_paid ?? 0);
            $refunded = (float) ($invoice->total_refunded ?? 0);
            $invoice->total_paid = max(0, $gross - $refunded);

            return $invoice;
        });

        return Inertia::render('school/modules/fees-management/fee-invoices/Index', [
            'invoices'         => $invoices,
            'filters'          => $request->only(['search', 'academic_session', 'term', 'status', 'school_class']),
            'academicSessions' => AcademicSession::orderByDesc('year')->get(['id', 'name']),
            'terms'            => Term::orderBy('position')->get(['id', 'name', 'academic_session_id']),
            'schoolClasses'    => SchoolClass::orderBy('name')->get(['id', 'name']),
            'statuses'         => FeeInvoiceStatus::options(),
        ]);
    }

    public function show(FeeInvoice $feeInvoice): Response
    {
        $this->authorize('view', $feeInvoice);

        $feeInvoice->load([
            'user',
            'academicStudent.academicClass.arm.schoolClass',
            'academicSession',
            'term',
            'studentFees.feeStructure.feeType',
            'payments.recordedBy',
            'refunds.requestedBy',
            'refunds.statusChangedBy',
            'refunds.statusChanges.changedBy',
            'refunds.bankAccount',
            'refunds.transferBank',
        ]);

        $studentFees = $feeInvoice->studentFees->map(fn ($fee) => [
            'uuid'            => $fee->uuid,
            'fee_type'        => $fee->feeStructure?->feeType?->name,
            'is_optional'     => $fee->feeStructure?->is_optional ?? false,
            'amount'          => $fee->amount,
            'discount_amount' => $fee->discount_amount,
            'discount_reason' => $fee->discount_reason,
            'is_waived'       => $fee->is_waived,
            'waive_reason'    => $fee->waive_reason,
        ]);

        $payments = $feeInvoice->payments->map(fn ($p) => [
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
            'created_at'       => $p->created_at->toDateString(),
        ]);

        // Totals — use model attributes (relationships already loaded above)
        $totalCharged   = (float) $feeInvoice->totalCharged;
        $totalPaid      = (float) $feeInvoice->totalPaid;
        $overpaidAmount = (float) $feeInvoice->overpaidAmount;

        return Inertia::render('school/modules/fees-management/fee-invoices/Show', [
            'invoice' => [
                'uuid'           => $feeInvoice->uuid,
                'invoice_number' => $feeInvoice->invoice_number,
                'status'      => $feeInvoice->status->value,
                'status_label'=> $feeInvoice->status->label(),
                'due_date'    => $feeInvoice->due_date?->toDateString(),
                'notes'       => $feeInvoice->notes,
                'created_at'  => $feeInvoice->created_at->toDateString(),
                'student'     => $feeInvoice->user ? [
                    'id'   => $feeInvoice->user->id,
                    'name' => $feeInvoice->user->name,
                ] : null,
                'academic_class' => $feeInvoice->academicStudent?->academicClass ? [
                    'uuid' => $feeInvoice->academicStudent->academicClass->uuid,
                    'name' => $feeInvoice->academicStudent->academicClass->name,
                ] : null,
                'enrollment_uuid' => $feeInvoice->academicStudent?->uuid,
                'session'     => $feeInvoice->academicSession ? [
                    'id'   => $feeInvoice->academicSession->id,
                    'name' => $feeInvoice->academicSession->name,
                ] : null,
                'term'        => $feeInvoice->term ? [
                    'id'   => $feeInvoice->term->id,
                    'uuid' => $feeInvoice->term->uuid,
                    'name' => $feeInvoice->term->name,
                ] : null,
                'total_charged'   => number_format($totalCharged, 2, '.', ''),
                'total_paid'      => number_format($totalPaid, 2, '.', ''),
                'balance'         => number_format(max(0, $totalCharged - $totalPaid), 2, '.', ''),
                'overpaid_amount' => number_format($overpaidAmount, 2, '.', ''),
            ],
            'studentFees'       => $studentFees,
            'payments'          => $payments,
            'refunds'           => $feeInvoice->refunds->map(fn ($r) => [
                'uuid'              => $r->uuid,
                'amount'            => $r->amount,
                'reason'            => $r->reason,
                'status'            => $r->status->value,
                'status_label'      => $r->status->label(),
                'status_changed_by' => $r->statusChangedBy?->name,
                'status_at'         => $r->status_at?->toDateString(),
                'rejection_reason'  => $r->isRejected()
                    ? $r->statusChanges->firstWhere('to_status', FeeRefundStatus::REJECTED->value)?->reason
                    : null,
                'bank_account'      => $r->bankAccount ? [
                    'bank_name'      => $r->bankAccount->bank_name,
                    'account_number' => $r->bankAccount->account_number,
                    'account_name'   => $r->bankAccount->account_name,
                ] : null,
                'requested_by'      => $r->requestedBy?->name,
                'created_at'        => $r->created_at->toDateString(),
                'transfer_reference'=> $r->transfer_reference,
                'transfer_bank'     => $r->transferBank ? [
                    'bank_name'      => $r->transferBank->bank_name,
                    'account_name'   => $r->transferBank->account_name,
                    'account_number' => $r->transferBank->account_number,
                ] : null,
                'notes'             => $r->notes,
                'status_history'    => $r->statusChanges->map(fn ($sc) => [
                    'from'       => $sc->from_status,
                    'to'         => $sc->to_status,
                    'changed_by' => $sc->changedBy?->name,
                    'reason'     => $sc->reason,
                    'changed_at' => $sc->changed_at?->format('d M Y, g:ia'),
                ]),
            ]),
            'paymentMethods'    => \App\Modules\School\FeesManagement\Enums\PaymentMethod::options(),
            'bankAccounts'      => BankAccount::query()
                ->where('owner_type', '=', MorphAlias::School->value)
                ->where('owner_id', '=', tenancy()->tenant->getKey())
                ->where('is_active', '=', true)
                ->orderBy('bank_name', 'asc')
                ->get(['id', 'uuid', 'bank_name', 'account_name', 'account_number'])
                ->map(fn ($a) => [
                    'id'             => $a->id,
                    'label'          => "{$a->bank_name} — {$a->account_name} ({$a->account_number})",
                ])
                ->values(),
            'userBankAccounts'  => BankAccount::query()
                ->where('owner_type', '=', MorphAlias::User->value)
                ->where('owner_id', '=', $feeInvoice->user_id)
                ->where('is_active', '=', true)
                ->orderBy('bank_name', 'asc')
                ->get(['id', 'bank_name', 'account_name', 'account_number'])
                ->map(fn ($a) => [
                    'id'    => $a->id,
                    'label' => "{$a->bank_name} — {$a->account_name} ({$a->account_number})",
                ])
                ->values(),
        ]);
    }
}
