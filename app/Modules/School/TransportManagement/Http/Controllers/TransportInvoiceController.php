<?php

namespace App\Modules\School\TransportManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use App\Modules\School\PaymentManagement\Enums\PaymentStatus;
use App\Modules\School\PaymentManagement\Http\Requests\StoreFeePaymentRequest;
use App\Modules\School\PaymentManagement\Models\Payment;
use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Enums\TransportInvoiceStatus;
use App\Modules\School\TransportManagement\Models\TransportInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TransportInvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', TransportInvoice::class);

        $query = TransportInvoice::with([
            'enrollment.user:id,name,email',
            'enrollment.schedule.transportRoute:id,name,code',
            'enrollment.schedule.term:id,name',
        ]);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(fn ($q) =>
                $q->whereHas('enrollment.user', fn ($u) =>
                    $u->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                )
            );
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $invoices = $query
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('school/modules/transport-management/transport-invoices/Index', [
            'invoices'  => $invoices,
            'statuses'  => TransportInvoiceStatus::options(),
            'filters'   => $request->only(['search', 'status']),
        ]);
    }

    public function show(TransportInvoice $transport_invoice): Response
    {
        Gate::authorize('view', $transport_invoice);

        $transport_invoice->load([
            'enrollment.user:id,name,email',
            'enrollment.enrolledBy:id,name',
            'enrollment.schedule.transportRoute:id,name,code',
            'enrollment.schedule.term:id,uuid,name',
            'enrollment.schedule.academicSession:id,uuid,name',
            'payments',
        ]);

        return Inertia::render('school/modules/transport-management/transport-invoices/Show', [
            'invoice'            => $transport_invoice,
            'invoiceStatuses'    => TransportInvoiceStatus::options(),
            'enrollmentStatuses' => TransportEnrollmentStatus::options(),
            'scheduleTypes'      => ScheduleType::options(),
            'bankAccounts'       => BankAccount::query()
                ->where('owner_type', MorphAlias::School->value)
                ->where('owner_id', tenancy()->tenant->getKey())
                ->where('is_active', true)
                ->orderBy('bank_name', 'asc')
                ->get(['id', 'bank_name', 'account_name', 'account_number'])
                ->map(fn ($a) => [
                    'id'    => $a->id,
                    'label' => "{$a->bank_name} — {$a->account_name} ({$a->account_number})",
                ])
                ->values(),
            'paymentMethods'     => PaymentMethod::options(),
            'canRecordPayment'   => Gate::check('create', Payment::class),
        ]);
    }

    public function storePayment(StoreFeePaymentRequest $request, TransportInvoice $transport_invoice): RedirectResponse
    {
        Gate::authorize('create', Payment::class);

        if ($transport_invoice->status === TransportInvoiceStatus::CANCELLED) {
            return back()->withErrors(['amount' => 'Cannot record a payment for a cancelled invoice.']);
        }

        $transport_invoice->load('enrollment');

        $transport_invoice->payments()->create([
            'user_id'          => $transport_invoice->enrollment->user_id,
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

        return back()->with('success', 'Payment recorded and is pending confirmation.');
    }
}
