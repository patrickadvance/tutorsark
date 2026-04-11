<?php

namespace App\Modules\School\FeesManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\FeesManagement\Actions\ApplyStudentFeeDiscount;
use App\Modules\School\FeesManagement\Http\Requests\ApplyStudentFeeDiscountRequest;
use App\Modules\School\FeesManagement\Models\StudentFee;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentFeeController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', StudentFee::class);

        $query = StudentFee::with([
            'user',
            'feeStructure.feeType',
            'feeStructure.term',
            'feeStructure.schoolClass',
            'feeStructure.academicSession',
        ]);

        if ($request->filled('search')) {
            $query->whereHas('user', fn ($q) =>
                $q->where('name', 'like', '%' . $request->search . '%')
            );
        }

        if ($request->filled('academic_session') && $request->academic_session !== 'all') {
            $query->whereHas('feeStructure', fn ($q) =>
                $q->where('academic_session_id', $request->academic_session)
            );
        }

        if ($request->filled('term') && $request->term !== 'all') {
            $query->whereHas('feeStructure', fn ($q) =>
                $q->where('term_id', $request->term)
            );
        }

        if ($request->filled('school_class') && $request->school_class !== 'all') {
            $query->whereHas('feeStructure', fn ($q) =>
                $q->where('school_class_id', $request->school_class)
            );
        }

        if ($request->filled('is_waived') && $request->is_waived !== 'all') {
            $query->where('is_waived', $request->is_waived === '1');
        }

        $query->orderByDesc('created_at');

        $studentFees = $query->paginate(25)->withQueryString();

        return Inertia::render('school/modules/fees-management/student-fees/Index', [
            'studentFees'      => $studentFees,
            'filters'          => $request->only(['search', 'academic_session', 'term', 'school_class', 'is_waived']),
            'academicSessions' => AcademicSession::orderByDesc('year')->get(['id', 'name']),
            'terms'            => Term::orderBy('position')->get(['id', 'name', 'academic_session_id']),
            'schoolClasses'    => SchoolClass::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Apply or update a discount on a specific student fee.
     */
    public function applyDiscount(
        ApplyStudentFeeDiscountRequest $request,
        StudentFee $studentFee,
        ApplyStudentFeeDiscount $action,
    ): RedirectResponse {
        $this->authorize('update', $studentFee);

        $action->handle($studentFee, $request->validated(), $request->user());

        // Discount changes totalCharged — resync the invoice status.
        $studentFee->feeInvoice?->syncStatus();

        return redirect()->back()->with('success', 'Discount applied successfully.');
    }

    /**
     * Toggle the waived state of a student fee, recording audit fields.
     */
    public function waive(Request $request, StudentFee $studentFee): RedirectResponse
    {
        $this->authorize('update', $studentFee);

        if ($studentFee->is_waived) {
            $studentFee->update([
                'is_waived'   => false,
                'waive_reason' => null,
                'waived_by'   => null,
                'waived_at'   => null,
            ]);

            // Reinstating a fee increases totalCharged — resync invoice status.
            $studentFee->feeInvoice?->syncStatus();

            return redirect()->back()->with('success', 'Waiver removed.');
        }

        $studentFee->update([
            'is_waived'    => true,
            'waive_reason' => $request->input('waive_reason'),
            'waived_by'    => $request->user()->id,
            'waived_at'    => now(),
        ]);

        // Waiving a fee reduces totalCharged — resync invoice status.
        $studentFee->feeInvoice?->syncStatus();

        return redirect()->back()->with('success', 'Fee marked as waived.');
    }
}
