<?php

namespace App\Modules\School\PaymentManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use App\Modules\School\PaymentManagement\Enums\InvoiceStatus;
use App\Modules\School\PaymentManagement\Enums\PaymentStatus;
use App\Modules\School\PaymentManagement\Enums\InvoiceType;
use App\Modules\School\PaymentManagement\Enums\RefundStatus;
use App\Modules\School\PaymentManagement\Models\Invoice;
use App\Modules\School\PaymentManagement\Models\InvoiceRefund;
use App\Modules\School\PaymentManagement\Models\Payment;
use App\Modules\School\PaymentManagement\Permissions\InvoicePermissions;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PaymentManagementDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        abort_unless(
            $request->user()->hasPermissionTo(InvoicePermissions::VIEW_INVOICES->value),
            403
        );

        // -- Filters -----------------------------------------------------------

        $activeTerm = Term::active()->first();

        $termId = $request->filled('term') && $request->term !== 'all'
            ? (int) $request->term
            : $activeTerm?->id;

        $sessionId = $request->filled('session') && $request->input('session') !== 'all'
            ? (int) $request->input('session')
            : null;

        $invoiceType = $request->filled('type') && $request->type !== 'all'
            ? InvoiceType::tryFrom($request->type)
            : null;

        // -- Reusable query scopes ---------------------------------------------

        $invoiceScope = fn () => Invoice::query()
            ->when($invoiceType, fn ($q) => $q->where('type', $invoiceType->value))
            ->when($termId,      fn ($q) => $q->where('term_id', $termId))
            ->when($sessionId,   fn ($q) => $q->where('academic_session_id', $sessionId));

        $paymentScope = fn () => Payment::query()
            ->where('payable_type', 'invoice')
            ->whereHasMorph('payable', Invoice::class, fn ($q) => $q
                ->when($invoiceType, fn ($q2) => $q2->where('type', $invoiceType->value))
                ->when($termId,      fn ($q2) => $q2->where('term_id', $termId))
                ->when($sessionId,   fn ($q2) => $q2->where('academic_session_id', $sessionId))
            );

        // -- Invoice stats -----------------------------------------------------

        $invoiceCounts = (clone $invoiceScope())
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        $invoiceByType = (clone $invoiceScope())
            ->select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->pluck('count', 'type');

        // -- Collection stats --------------------------------------------------

        // Only confirmed payments count as collected revenue.
        $totalCollected = (float) (clone $paymentScope())
            ->where('status', PaymentStatus::Confirmed->value)
            ->sum('amount');

        $totalExpected = (float) DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->when($invoiceType, fn ($q) => $q->where('invoices.type', $invoiceType->value))
            ->when($termId,      fn ($q) => $q->where('invoices.term_id', $termId))
            ->when($sessionId,   fn ($q) => $q->where('invoices.academic_session_id', $sessionId))
            ->where('invoice_items.is_waived', false)
            ->whereNull('invoices.deleted_at')
            ->whereNull('invoice_items.deleted_at')
            ->selectRaw('SUM(invoice_items.total_amount - invoice_items.discount_amount) as total')
            ->value('total') ?? 0.0;

        $collectionRate = $totalExpected > 0
            ? round(($totalCollected / $totalExpected) * 100, 1)
            : 0.0;

        $totalOverpaid = (float) DB::table('invoices as i')
            ->when($invoiceType, fn ($q) => $q->where('i.type', $invoiceType->value))
            ->when($termId,      fn ($q) => $q->where('i.term_id', $termId))
            ->when($sessionId,   fn ($q) => $q->where('i.academic_session_id', $sessionId))
            ->whereNull('i.deleted_at')
            ->selectRaw("
                COALESCE(SUM(
                    GREATEST(0,
                        COALESCE((
                            SELECT SUM(p.amount) FROM payments p
                            WHERE p.payable_type = 'invoice' AND p.payable_id = i.id
                              AND p.status = 'confirmed' AND p.deleted_at IS NULL
                        ), 0) -
                        COALESCE((
                            SELECT SUM(ii.total_amount - ii.discount_amount)
                            FROM invoice_items ii
                            WHERE ii.invoice_id = i.id AND ii.is_waived = 0 AND ii.deleted_at IS NULL
                        ), 0)
                    )
                ), 0) as total_overpaid
            ")
            ->value('total_overpaid') ?? 0.0;

        // -- Payments by method ------------------------------------------------

        $paymentsByMethod = (clone $paymentScope())
            ->where('status', PaymentStatus::Confirmed->value)
            ->select('channel', DB::raw('sum(amount) as total'), DB::raw('count(*) as count'))
            ->groupBy('channel')
            ->get()
            ->map(fn ($row) => [
                'method' => ($row->channel instanceof PaymentMethod
                    ? $row->channel
                    : PaymentMethod::from($row->channel))->label(),
                'total'  => (float) $row->total,
                'count'  => (int)   $row->count,
            ])
            ->sortByDesc('total')
            ->values();

        // -- Daily collections (last 30 days) ----------------------------------

        $dailyCollections = (clone $paymentScope())
            ->where('status', PaymentStatus::Confirmed->value)
            ->select(DB::raw('DATE(paid_at) as date'), DB::raw('sum(amount) as total'))
            ->where('paid_at', '>=', now()->subDays(29)->startOfDay())
            ->groupBy(DB::raw('DATE(paid_at)'))
            ->orderBy('date')
            ->get()
            ->map(fn ($row) => ['date' => $row->date, 'total' => (float) $row->total]);

        // -- Recent payments (10) ---------------------------------------------

        $recentPayments = (clone $paymentScope())
            ->with(['user', 'payable'])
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
                'invoice_type'   => $p->payable?->type?->label() ?? '-',
                'status'         => $p->status->value,
                'status_label'   => $p->status->label(),
            ]);

        // -- Refund stats -----------------------------------------------------

        $refundScope = fn () => InvoiceRefund::query()
            ->whereHas('invoice', fn ($q) => $q
                ->when($invoiceType, fn ($q2) => $q2->where('type', $invoiceType->value))
                ->when($termId,      fn ($q2) => $q2->where('term_id', $termId))
                ->when($sessionId,   fn ($q2) => $q2->where('academic_session_id', $sessionId))
            );

        $refundCounts = (clone $refundScope())
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        $totalRefunded = (float) (clone $refundScope())
            ->whereIn('status', [RefundStatus::APPROVED->value, RefundStatus::PROCESSED->value])
            ->sum('amount');

        // Left to refund = gross overpaid across all invoices minus already-refunded amount.
        $totalRefundBalance = max(0.0, $totalOverpaid - $totalRefunded);

        $pendingRefundList = (clone $refundScope())
            ->with(['user', 'requestedBy', 'invoice'])
            ->where('status', RefundStatus::PENDING->value)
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
                'invoice_uuid' => $r->invoice?->uuid,
                'invoice_type' => $r->invoice?->type?->label() ?? '-',
            ]);

        // -- Outstanding balances (uses syncStatus-maintained balance column) --

        $outstandingStudents = (clone $invoiceScope())
            ->join('users', 'invoices.user_id', '=', 'users.id')
            ->whereIn('invoices.status', [InvoiceStatus::PENDING->value, InvoiceStatus::PARTIAL->value])
            ->where('invoices.balance', '>', 0)
            ->select(
                'invoices.uuid as invoice_uuid',
                'invoices.type as invoice_type',
                'invoices.total as charged',
                'invoices.balance',
                'users.name as student',
            )
            ->orderByDesc('invoices.balance')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'invoice_uuid' => $row->invoice_uuid,
                'invoice_type' => InvoiceType::from($row->invoice_type)->label(),
                'student'      => $row->student,
                'charged'      => (float) $row->charged,
                'balance'      => (float) $row->balance,
            ]);

        // -- Filter options ----------------------------------------------------

        $sessions = AcademicSession::orderByDesc('year')->get(['id', 'name']);
        $terms    = Term::orderBy('position')->get(['id', 'name', 'academic_session_id']);

        return Inertia::render('school/modules/payment-management/Dashboard', [
            'filters' => [
                'term'    => $termId      ? (string) $termId      : 'all',
                'session' => $sessionId   ? (string) $sessionId   : 'all',
                'type'    => $invoiceType ? $invoiceType->value    : 'all',
            ],
            'sessions'     => $sessions->map(fn ($s) => ['id' => $s->id, 'name' => $s->name]),
            'terms'        => $terms->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'academic_session_id' => $t->academic_session_id]),
            'activeTerm'   => $activeTerm ? ['id' => $activeTerm->id, 'name' => $activeTerm->name] : null,
            'invoiceTypes' => InvoiceType::options(),

            'invoiceStats' => [
                'total'     => $invoiceCounts->sum(),
                'paid'      => (int) ($invoiceCounts[InvoiceStatus::PAID->value]      ?? 0),
                'partial'   => (int) ($invoiceCounts[InvoiceStatus::PARTIAL->value]   ?? 0),
                'pending'   => (int) ($invoiceCounts[InvoiceStatus::PENDING->value]   ?? 0),
                'cancelled' => (int) ($invoiceCounts[InvoiceStatus::CANCELLED->value] ?? 0),
                'by_type'   => collect(InvoiceType::cases())->map(fn ($t) => [
                    'label' => $t->label(),
                    'count' => (int) ($invoiceByType[$t->value] ?? 0),
                ])->values()->all(),
            ],

            'collectionStats' => [
                'total_expected'      => $totalExpected,
                'total_collected'     => $totalCollected,
                'collection_rate'     => $collectionRate,
                'total_refunded'      => $totalRefunded,
                'total_overpaid'      => $totalOverpaid,
                'total_refund_balance'=> $totalRefundBalance,
            ],

            'paymentsByMethod' => $paymentsByMethod,
            'dailyCollections' => $dailyCollections,
            'recentPayments'   => $recentPayments,

            'refundStats' => [
                'pending'   => (int) ($refundCounts[RefundStatus::PENDING->value]   ?? 0),
                'approved'  => (int) ($refundCounts[RefundStatus::APPROVED->value]  ?? 0),
                'processed' => (int) ($refundCounts[RefundStatus::PROCESSED->value] ?? 0),
                'rejected'  => (int) ($refundCounts[RefundStatus::REJECTED->value]  ?? 0),
            ],
            'pendingRefunds'      => $pendingRefundList,
            'outstandingStudents' => $outstandingStudents,
        ]);
    }
}
