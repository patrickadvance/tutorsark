<?php

namespace App\Modules\School\StudentManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\FeesManagement\Actions\GenerateStudentFees;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\FeesManagement\Models\FeeStructure;
use App\Modules\School\FeesManagement\Models\StudentFee;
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

        $studentFees = StudentFee::where('academic_student_id', $academicStudent->id)
            ->whereHas('feeStructure', fn ($q) => $q->where('term_id', $term->id))
            ->with([
                'feeStructure.feeType',
                'feeStructure.term',
            ])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (StudentFee $fee) => [
                'uuid'            => $fee->uuid,
                'amount'          => $fee->amount,
                'discount_amount' => $fee->discount_amount,
                'discount_reason' => $fee->discount_reason,
                'is_waived'       => $fee->is_waived,
                'waive_reason'    => $fee->waive_reason,
                'waived_at'       => $fee->waived_at?->toDateString(),
                'fee_type'        => $fee->feeStructure?->feeType?->name,
                'term'            => $fee->feeStructure?->term?->name,
                'term_position'   => $fee->feeStructure?->term?->position ?? 999,
                'is_optional'     => $fee->feeStructure?->is_optional ?? false,
                'created_at'      => $fee->created_at?->toDateString(),
            ]);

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

        $termFeeCounts = StudentFee::where('academic_student_id', $academicStudent->id)
            ->join('fee_structures', 'student_fees.fee_structure_id', '=', 'fee_structures.id')
            ->join('terms', 'fee_structures.term_id', '=', 'terms.id')
            ->selectRaw('terms.uuid as term_uuid, count(student_fees.id) as cnt')
            ->groupBy('terms.uuid')
            ->pluck('cnt', 'term_uuid');

        // Load the invoice for this student + term (if it exists)
        $invoice = FeeInvoice::where('user_id', $academicStudent->user_id)
            ->where('term_id', $term->id)
            ->with('payments')
            ->first();

        $invoiceData = null;
        if ($invoice) {
            $invoice->load('studentFees', 'refunds');
            $totalCharged = (float) $invoice->totalCharged;
            $totalPaid    = (float) $invoice->totalPaid;
            $invoiceData  = [
                'uuid'           => $invoice->uuid,
                'invoice_number' => $invoice->invoice_number,
                'status'        => $invoice->status->value,
                'status_label'  => $invoice->status->label(),
                'due_date'      => $invoice->due_date?->toDateString(),
                'total_charged' => number_format($totalCharged, 2, '.', ''),
                'total_paid'    => number_format($totalPaid, 2, '.', ''),
                'balance'       => number_format(max(0, $totalCharged - $totalPaid), 2, '.', ''),
                'payments'      => $invoice->payments->map(fn ($p) => [
                    'uuid'                 => $p->uuid,
                    'amount'               => $p->amount,
                    'payment_method'       => $p->payment_method->value,
                    'payment_method_label' => $p->payment_method->label(),
                    'payment_date'         => $p->payment_date->toDateString(),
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
        $this->authorize('create', StudentFee::class);

        $academicClass = $academicStudent->academicClass;

        if (! $academicClass) {
            return redirect()->back()->with('error', 'Student is not assigned to a class.');
        }

        $termId = $request->input('term_id') ? (int) $request->input('term_id') : null;
        $count = app(GenerateStudentFees::class)->handle($academicClass, $termId);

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
        $this->authorize('create', StudentFee::class);

        $request->validate([
            'fee_structure_uuid' => ['required', 'string', 'exists:fee_structures,uuid'],
        ]);

        $academicClass = $academicStudent->academicClass;

        if (! $academicClass) {
            return redirect()->back()->with('error', 'Student is not assigned to a class.');
        }

        $feeStructure = FeeStructure::where('uuid', $request->fee_structure_uuid)->firstOrFail();

        $exists = StudentFee::where('user_id', $academicStudent->user_id)
            ->where('fee_structure_id', $feeStructure->id)
            ->whereNull('deleted_at')
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'This optional fee has already been added for this student.');
        }

        // Ensure a FeeInvoice exists for this student + term
        $invoice = FeeInvoice::firstOrCreate(
            [
                'school_id' => $academicClass->school_id,
                'user_id'   => $academicStudent->user_id,
                'term_id'   => $feeStructure->term_id,
            ],
            [
                'academic_student_id' => $academicStudent->id,
                'academic_session_id' => $feeStructure->academic_session_id,
                'status'              => 'pending',
            ]
        );

        StudentFee::create([
            'school_id'           => $academicClass->school_id,
            'user_id'             => $academicStudent->user_id,
            'academic_student_id' => $academicStudent->id,
            'fee_invoice_id'      => $invoice->id,
            'fee_structure_id'    => $feeStructure->id,
            'amount'              => $feeStructure->amount,
            'discount_amount'     => 0,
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
