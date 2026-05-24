<?php

namespace App\Modules\School\FeesManagement\Http\Controllers;

use App\Modules\School\FeesManagement\Permissions\FeeInvoicePermissions;
use App\Http\Controllers\Controller;
use App\Modules\School\FeesManagement\Enums\FeeInvoiceStatus;
use App\Modules\School\FeesManagement\Enums\FeeRefundStatus;
use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\PaymentManagement\Models\Payment;
use App\Modules\School\FeesManagement\Models\FeeRefund;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FeeManagementDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        abort_unless(
            $request->user()->hasPermissionTo(FeeInvoicePermissions::VIEW_FEE_INVOICES->value),
            403
        );

        // ── Filter context ────────────────────────────────────────────────────

        $activeTerm = Term::active()->first();
        $termId     = $request->filled('term') && $request->term !== 'all'
            ? (int) $request->term
            : $activeTerm?->id;

        $sessionId = $request->filled('session') && $request->input('session') !== 'all'
            ? (int) $request->input('session')
            : null;

        // ── Invoice query scope ───────────────────────────────────────────────

        $invoiceScope = fn () => FeeInvoice::query()
            ->when($termId,    fn ($q) => $q->where('term_id', $termId))
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId));

        // ── Invoice stats ─────────────────────────────────────────────────────

        $invoiceCounts = (clone $invoiceScope())->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        $totalInvoices = $invoiceCounts->sum();
        $paidInvoices     = (int) ($invoiceCounts[FeeInvoiceStatus::PAID->value]      ?? 0);
        $partialInvoices  = (int) ($invoiceCounts[FeeInvoiceStatus::PARTIAL->value]   ?? 0);
        $pendingInvoices  = (int) ($invoiceCounts[FeeInvoiceStatus::PENDING->value]   ?? 0);
        $cancelledInvoices = (int) ($invoiceCounts[FeeInvoiceStatus::CANCELLED->value] ?? 0);

        // ── Payment stats ─────────────────────────────────────────────────────

        $paymentScope = fn () => Payment::query()
            ->where('payable_type', 'fee_invoice')
            ->when($termId,    fn ($q) => $q->whereHasMorph('payable', FeeInvoice::class, fn ($qi) => $qi->where('term_id', $termId)))
            ->when($sessionId, fn ($q) => $q->whereHasMorph('payable', FeeInvoice::class, fn ($qi) => $qi->where('academic_session_id', $sessionId)));

        $totalCollected = (float) (clone $paymentScope())->sum('amount');

        // Payments by method
        $paymentsByMethod = (clone $paymentScope())
            ->select('channel', DB::raw('sum(amount) as total'), DB::raw('count(*) as count'))
            ->groupBy('channel')
            ->get()
            ->map(fn ($row) => [
                'method' => ($row->channel instanceof PaymentMethod ? $row->channel : PaymentMethod::from($row->channel))->label(),
                'total'  => (float) $row->total,
                'count'  => (int) $row->count,
            ])
            ->sortByDesc('total')
            ->values();

        // Daily collections — last 30 days
        $dailyCollections = (clone $paymentScope())
            ->select(DB::raw('DATE(paid_at) as date'), DB::raw('sum(amount) as total'))
            ->where('paid_at', '>=', now()->subDays(29)->startOfDay())
            ->groupBy(DB::raw('DATE(paid_at)'))
            ->orderBy('date')
            ->get()
            ->map(fn ($row) => [
                'date'  => $row->date,
                'total' => (float) $row->total,
            ]);

        // Recent payments (10)
        $recentPayments = (clone $paymentScope())
            ->with(['user', 'payable.term'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn ($p) => [
                'uuid'           => $p->uuid,
                'student'        => $p->user?->name,
                'amount'         => (float) $p->amount,
                'method'         => $p->channel->label(),
                'date'           => $p->paid_at->toDateString(),
                'receipt_number' => $p->receipt_number,
            ]);

        // ── Expected vs collected (non-waived fee lines) ───────────────────────

        $totalExpected = (float) DB::table('student_fees')
            ->join('fee_invoices', 'student_fees.fee_invoice_id', '=', 'fee_invoices.id')
            ->when($termId,    fn ($q) => $q->where('fee_invoices.term_id', $termId))
            ->when($sessionId, fn ($q) => $q->where('fee_invoices.academic_session_id', $sessionId))
            ->where('student_fees.is_waived', false)
            ->whereNull('fee_invoices.deleted_at')
            ->whereNull('student_fees.deleted_at')
            ->select(DB::raw('SUM(student_fees.amount - student_fees.discount_amount) as total'))
            ->value('total') ?? 0.0;

        $collectionRate = $totalExpected > 0
            ? round(($totalCollected / $totalExpected) * 100, 1)
            : 0.0;

        // Total overpaid: sum of per-invoice excess (paid > charged)
        $totalOverpaid = (float) DB::table('fee_invoices as fi')
            ->when($termId,    fn ($q) => $q->where('fi.term_id', $termId))
            ->when($sessionId, fn ($q) => $q->where('fi.academic_session_id', $sessionId))
            ->whereNull('fi.deleted_at')
            ->selectRaw("
                COALESCE(SUM(
                    GREATEST(0,
                        COALESCE((SELECT SUM(fp.amount) FROM payments fp WHERE fp.payable_type = 'fee_invoice' AND fp.payable_id = fi.id AND fp.deleted_at IS NULL), 0) -
                        COALESCE((SELECT SUM(sf.amount - sf.discount_amount) FROM student_fees sf WHERE sf.fee_invoice_id = fi.id AND sf.is_waived = 0 AND sf.deleted_at IS NULL), 0)
                    )
                ), 0) as total_overpaid
            ")
            ->value('total_overpaid') ?? 0.0;

        // ── Refund stats ──────────────────────────────────────────────────────

        $refundScope = fn () => FeeRefund::query()
            ->when($termId,    fn ($q) => $q->whereHas('feeInvoice', fn ($qi) => $qi->where('term_id', $termId)))
            ->when($sessionId, fn ($q) => $q->whereHas('feeInvoice', fn ($qi) => $qi->where('academic_session_id', $sessionId)));

        $refundCounts = (clone $refundScope())->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        $totalRefunded = (float) (clone $refundScope())
            ->where('status', FeeRefundStatus::PROCESSED->value)
            ->sum('amount');

        $pendingRefunds = (int) ($refundCounts[FeeRefundStatus::PENDING->value] ?? 0);

        // Recent pending refunds
        $pendingRefundList = (clone $refundScope())
            ->with(['user', 'requestedBy'])
            ->where('status', FeeRefundStatus::PENDING->value)
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'uuid'         => $r->uuid,
                'student'      => $r->user?->name,
                'amount'       => (float) $r->amount,
                'reason'       => $r->reason,
                'requested_by' => $r->requestedBy?->name,
                'created_at'   => $r->created_at->toDateString(),
                'invoice_uuid' => $r->feeInvoice?->uuid,
            ]);

        // ── Outstanding balance leaders (top 10 students with most owed) ──────
        // Use correlated subqueries to avoid Cartesian-product duplication when
        // joining both student_fees and fee_payments on the same invoice row.

        $outstandingStudents = DB::table('fee_invoices')
            ->join('users', 'fee_invoices.user_id', '=', 'users.id')
            ->when($termId,    fn ($q) => $q->where('fee_invoices.term_id', $termId))
            ->when($sessionId, fn ($q) => $q->where('fee_invoices.academic_session_id', $sessionId))
            ->where('fee_invoices.status', FeeInvoiceStatus::PENDING->value)
            ->whereNull('fee_invoices.deleted_at')
            ->select(
                'fee_invoices.uuid as invoice_uuid',
                'users.name as student',
                DB::raw('COALESCE((
                    SELECT SUM(sf.amount - sf.discount_amount)
                    FROM student_fees sf
                    WHERE sf.fee_invoice_id = fee_invoices.id
                      AND sf.is_waived = 0
                      AND sf.deleted_at IS NULL
                ), 0) as charged'),
                DB::raw('COALESCE((
                    SELECT SUM(fp.amount)
                    FROM payments fp
                    WHERE fp.payable_type = \'fee_invoice\' AND fp.payable_id = fee_invoices.id AND fp.deleted_at IS NULL
                ), 0) as paid'),
            )
            ->groupBy('fee_invoices.uuid', 'fee_invoices.id', 'users.name')
            ->orderByDesc('charged')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'invoice_uuid' => $row->invoice_uuid,
                'student'      => $row->student,
                'charged'      => (float) $row->charged,
                'paid'         => (float) $row->paid,
                'balance'      => (float) max(0, $row->charged - $row->paid),
            ])
            ->filter(fn ($row) => $row['balance'] > 0)
            ->sortByDesc('balance')
            ->values();

        // ── Filter options ────────────────────────────────────────────────────

        $sessions = AcademicSession::orderByDesc('year')->get(['id', 'name']);
        $terms    = Term::orderBy('position')->get(['id', 'name', 'academic_session_id']);

        return Inertia::render('school/modules/fees-management/Dashboard', [
            'filters' => [
                'term'    => $termId    ? (string) $termId    : 'all',
                'session' => $sessionId ? (string) $sessionId : 'all',
            ],
            'sessions' => $sessions->map(fn ($s) => ['id' => $s->id, 'name' => $s->name]),
            'terms'    => $terms->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'academic_session_id' => $t->academic_session_id]),
            'activeTerm' => $activeTerm ? ['id' => $activeTerm->id, 'name' => $activeTerm->name] : null,

            // Invoice
            'invoiceStats' => [
                'total'     => $totalInvoices,
                'paid'      => $paidInvoices,
                'partial'   => $partialInvoices,
                'pending'   => $pendingInvoices,
                'cancelled' => $cancelledInvoices,
            ],

            // Collections
            'collectionStats' => [
                'total_expected'  => $totalExpected,
                'total_collected' => $totalCollected,
                'collection_rate' => $collectionRate,
                'total_refunded'  => $totalRefunded,
                'total_overpaid'  => $totalOverpaid,
            ],

            'paymentsByMethod'  => $paymentsByMethod,
            'dailyCollections'  => $dailyCollections,
            'recentPayments'    => $recentPayments,

            // Refunds
            'refundStats' => [
                'pending'   => $pendingRefunds,
                'approved'  => (int) ($refundCounts[FeeRefundStatus::APPROVED->value]  ?? 0),
                'processed' => (int) ($refundCounts[FeeRefundStatus::PROCESSED->value] ?? 0),
                'rejected'  => (int) ($refundCounts[FeeRefundStatus::REJECTED->value]  ?? 0),
            ],
            'pendingRefunds'     => $pendingRefundList,

            // Outstanding
            'outstandingStudents' => $outstandingStudents,
        ]);
    }
}
