<?php

namespace App\Modules\School\StudentManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\FeesManagement\Actions\GenerateSchoolFeeInvoice;
use App\Modules\School\FeesManagement\Models\FeeStructure;
use App\Modules\School\FinanceManagement\Enums\InvoiceItemCategory;
use App\Modules\School\FinanceManagement\Enums\InvoiceType;
use App\Modules\School\FinanceManagement\Models\Invoice;
use App\Modules\School\FinanceManagement\Models\InvoiceItem;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Actions\EnrolStudent;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Http\Requests\StoreAcademicStudentRequest;
use App\Modules\School\StudentManagement\Http\Requests\UpdateAcademicStudentRequest;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicStudentController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreAcademicStudentRequest $request, EnrolStudent $action): RedirectResponse
    {
        $this->authorize('create', AcademicStudent::class);

        $validated                 = $request->validated();
        $validated['status']       = EnrollmentStatus::ENROLLED->value;
        $validated['status_by']    = Auth::id();
        $validated['status_at']    = now();
        $validated['enrolled_by']  = Auth::id();
        $validated['enrolled_at']  = $validated['enrolled_at'] ?? now()->toDateString();

        $action->handle($validated);

        return redirect()->back()->with('success', 'Student enrolled successfully.');
    }

    public function show(AcademicStudent $academicStudent): Response
    {
        $this->authorize('view', $academicStudent);

        $academicStudent->load([
            'user',
            'user.profile',
            'academicClass.session',
            'academicClass.arm.schoolClass',
            'enrolledBy',
            'statusChangedBy',
            'idCard',
        ]);

        $academicClass = $academicStudent->academicClass;

        $terms = $academicClass
            ? Term::where('academic_session_id', $academicClass->academic_session_id)
                ->orderBy('position')
                ->get(['uuid', 'name'])
            : collect();

        return Inertia::render('school/modules/class-management/academic-classes/students/Show', [
            'enrollment' => [
                'uuid'        => $academicStudent->uuid,
                'status'      => $academicStudent->status->value,
                'enrolled_at' => $academicStudent->enrolled_at?->toDateString(),
                'user'        => $academicStudent->user ? [
                    'id'     => $academicStudent->user->id,
                    'name'   => $academicStudent->user->name,
                    'email'  => $academicStudent->user->email,
                    'avatar' => $academicStudent->user->avatar,
                ] : null,
                'id_card' => $academicStudent->idCard ? [
                    'uuid'         => $academicStudent->idCard->uuid,
                    'card_number'  => $academicStudent->idCard->card_number,
                    'is_active'    => $academicStudent->idCard->is_active,
                    'download_url' => '/id-card-management/id-cards/' . $academicStudent->idCard->uuid . '/download',
                ] : null,
            ],
            'academicClass' => $academicClass ? [
                'id'      => $academicClass->id,
                'uuid'    => $academicClass->uuid,
                'name'    => $academicClass->name,
                'session' => $academicClass->session ? [
                    'id'   => $academicClass->session->id,
                    'uuid' => $academicClass->session->uuid,
                    'name' => $academicClass->session->name,
                ] : null,
            ] : null,
            'firstTermUuid'      => $terms->first()?->uuid,
            'terms'              => $terms->map(fn ($t) => ['uuid' => $t->uuid, 'name' => $t->name])->values(),
            'enrollmentStatuses' => EnrollmentStatus::options(),
        ]);
    }

    public function fees(AcademicStudent $academicStudent, Term $term): Response
    {
        $this->authorize('view', $academicStudent);

        $academicStudent->load([
            'user',
            'academicClass.session',
            'academicClass.arm.schoolClass',
        ]);

        $academicClass = $academicStudent->academicClass;

        // Load the school-fee invoice for this student + term
        $invoice = Invoice::query()
            ->where('user_id', $academicStudent->user_id)
            ->where('term_id', $term->id)
            ->where('type', InvoiceType::SCHOOL_FEE->value)
            ->with(['payments', 'invoiceItems.itemable.feeType', 'invoiceItems.itemable.term'])
            ->first();

        $studentFees = $invoice
            ? $invoice->invoiceItems->map(fn (InvoiceItem $item) => [
                'uuid'            => $item->uuid,
                'amount'          => $item->total_amount,
                'discount_amount' => $item->discount_amount,
                'discount_reason' => $item->discount_reason,
                'is_waived'       => $item->is_waived,
                'waive_reason'    => $item->waive_reason,
                'waived_at'       => $item->waived_at?->toDateString(),
                'fee_type'        => $item->itemable?->feeType?->name,
                'term'            => $item->itemable?->term?->name,
                'term_position'   => $item->itemable?->term?->position ?? 999,
                'is_optional'     => $item->itemable?->is_optional ?? false,
                'created_at'      => $item->created_at?->toDateString(),
            ])->values()
            : collect();

        $optionalFeeStructures = $academicClass
            ? FeeStructure::applicableToAcademicClass($academicClass)
                ->where('is_optional', true)
                ->where('term_id', $term->id)
                ->with(['feeType:id,name', 'term:id,name'])
                ->get(['id', 'uuid', 'amount', 'fee_type_id', 'term_id'])
            : collect();

        $sessionTerms = $academicClass
            ? Term::where('academic_session_id', $academicClass->academic_session_id)
                ->orderBy('position')
                ->get(['id', 'uuid', 'name', 'position'])
            : collect();

        // Count invoice items per term for tab badges
        $termFeeCounts = Invoice::query()
            ->where('user_id', $academicStudent->user_id)
            ->where('type', InvoiceType::SCHOOL_FEE->value)
            ->withCount('invoiceItems')
            ->with('term:id,uuid')
            ->get()
            ->mapWithKeys(fn ($inv) => [$inv->term?->uuid => $inv->invoice_items_count]);

        $invoiceData = null;
        if ($invoice) {
            $totalCharged = (float) $invoice->total;
            $totalPaid    = $invoice->payments
                ->filter(fn ($p) => $p->status->value === 'confirmed')
                ->sum(fn ($p) => (float) $p->amount);
            $invoiceData = [
                'uuid'           => $invoice->uuid,
                'invoice_number' => $invoice->invoice_number,
                'status'         => $invoice->status->value,
                'status_label'   => $invoice->status->label(),
                'due_date'       => $invoice->due_date?->toDateString(),
                'total_charged'  => number_format($totalCharged, 2, '.', ''),
                'total_paid'     => number_format($totalPaid, 2, '.', ''),
                'balance'        => number_format(max(0, $totalCharged - $totalPaid), 2, '.', ''),
                'payments'       => $invoice->payments->map(fn ($p) => [
                    'uuid'                 => $p->uuid,
                    'amount'               => $p->amount,
                    'payment_method'       => $p->channel->value,
                    'payment_method_label' => $p->channel->label(),
                    'payment_date'         => $p->paid_at->toDateString(),
                    'reference_number'     => $p->reference_number,
                    'notes'                => $p->notes,
                    'created_at'           => $p->created_at->toDateString(),
                ]),
            ];
        }

        return Inertia::render('school/modules/class-management/academic-classes/students/Fees', [
            'enrollment' => [
                'uuid'        => $academicStudent->uuid,
                'status'      => $academicStudent->status->value,
                'enrolled_at' => $academicStudent->enrolled_at?->toDateString(),
                'user'        => $academicStudent->user ? [
                    'id'    => $academicStudent->user->id,
                    'name'  => $academicStudent->user->name,
                    'email' => $academicStudent->user->email,
                ] : null,
            ],
            'academicClass' => $academicClass ? [
                'id'      => $academicClass->id,
                'uuid'    => $academicClass->uuid,
                'name'    => $academicClass->name,
                'session' => $academicClass->session ? [
                    'id'   => $academicClass->session->id,
                    'uuid' => $academicClass->session->uuid,
                    'name' => $academicClass->session->name,
                ] : null,
            ] : null,
            'currentTerm'           => ['id' => $term->id, 'uuid' => $term->uuid, 'name' => $term->name],
            'studentFees'           => $studentFees,
            'optionalFeeStructures' => $optionalFeeStructures,
            'sessionTerms'          => $sessionTerms,
            'termFeeCounts'         => $termFeeCounts,
            'invoice'               => $invoiceData,
        ]);
    }

    public function generateFees(Request $request, AcademicStudent $academicStudent): RedirectResponse
    {
        $this->authorize('update', $academicStudent);
        $this->authorize('create', InvoiceItem::class);

        $academicClass = $academicStudent->academicClass;

        if (! $academicClass) {
            return redirect()->back()->with('error', 'Student is not assigned to a class.');
        }

        $termId = $request->input('term_id') ? (int) $request->input('term_id') : null;
        $count = app(GenerateSchoolFeeInvoice::class)->handle($academicClass, $termId);

        return redirect()->back()->with(
            'success',
            $count > 0
                ? "{$count} fee record(s) generated successfully."
                : 'No new fees to generate — all fees are already assigned.',
        );
    }

    public function addOptionalFee(Request $request, AcademicStudent $academicStudent): RedirectResponse
    {
        $this->authorize('update', $academicStudent);
        $this->authorize('create', InvoiceItem::class);

        $request->validate([
            'fee_structure_uuid' => ['required', 'string', 'exists:fee_structures,uuid'],
        ]);

        $academicClass = $academicStudent->academicClass;

        if (! $academicClass) {
            return redirect()->back()->with('error', 'Student is not assigned to a class.');
        }

        $feeStructure = FeeStructure::where('uuid', $request->fee_structure_uuid)->firstOrFail();

        // Ensure an invoice exists for this student + term (SCHOOL_FEE type)
        $invoice = Invoice::firstOrCreate(
            [
                'school_id' => $academicClass->school_id,
                'user_id'   => $academicStudent->user_id,
                'term_id'   => $feeStructure->term_id,
                'type'      => InvoiceType::SCHOOL_FEE->value,
            ],
            [
                'academic_session_id' => $feeStructure->academic_session_id,
                'status'              => 'pending',
            ]
        );

        $exists = InvoiceItem::query()
            ->where('invoice_id', $invoice->id)
            ->where('itemable_type', 'fee_structure')
            ->where('itemable_id', $feeStructure->id)
            ->whereNull('deleted_at')
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'This optional fee has already been added for this student.');
        }

        $invoice->invoiceItems()->create([
            'school_id'       => $academicClass->school_id,
            'itemable_type'   => 'fee_structure',
            'itemable_id'     => $feeStructure->id,
            'title'           => $feeStructure->feeType?->name ?? 'Fee',
            'category'        => InvoiceItemCategory::TUITION->value,
            'quantity'        => 1,
            'unit_amount'     => $feeStructure->amount,
            'total_amount'    => $feeStructure->amount,
            'discount_amount' => 0,
        ]);

        return redirect()->back()->with('success', 'Optional fee added successfully.');
    }

    public function update(UpdateAcademicStudentRequest $request, AcademicStudent $academicStudent): RedirectResponse
    {
        $this->authorize('update', $academicStudent);

        $academicStudent->update($request->validated());

        return redirect()->back()->with('success', 'Enrollment updated successfully.');
    }

    public function changeStatus(Request $request, AcademicStudent $academicStudent): RedirectResponse
    {
        $this->authorize('update', $academicStudent);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(EnrollmentStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $academicStudent->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        return redirect()->back()->with('success', 'Enrollment status updated successfully.');
    }
}
