<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\FeesManagement\Actions\GenerateStudentFees;
use App\Modules\School\FeesManagement\Models\StudentFee;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AcademicClassFeesController extends Controller
{
    use AuthorizesRequests;

    public function index(AcademicClass $academicClass): Response
    {
        $this->authorize('view', $academicClass);

        $academicClass->load(['session', 'arm.schoolClass']);

        $applicableFees = $academicClass->applicableFeeStructures()
            ->with(['feeType', 'term'])
            ->get()
            ->map(fn ($fee) => [
                'uuid'        => $fee->uuid,
                'fee_type'    => $fee->feeType->name,
                'description' => $fee->description,
                'term'        => $fee->term->name,
                'term_sort'   => $fee->term->position,
                'amount'      => $fee->amount,
                'is_optional' => $fee->is_optional,
            ]);

        $sessionTerms = Term::where('academic_session_id', $academicClass->academic_session_id)
            ->orderBy('position')
            ->get(['name', 'position'])
            ->map(fn ($term) => ['name' => $term->name, 'position' => $term->position]);

        return Inertia::render('school/modules/class-management/academic-classes/fees/Index', [
            'academicClass' => [
                'uuid'    => $academicClass->uuid,
                'name'    => $academicClass->name,
                'status'  => $academicClass->status,
                'session' => $academicClass->session
                    ? ['uuid' => $academicClass->session->uuid, 'name' => $academicClass->session->name]
                    : null,
            ],
            'applicableFees' => $applicableFees,
            'sessionTerms'   => $sessionTerms,
        ]);
    }

    public function generate(Request $request, AcademicClass $academicClass): RedirectResponse
    {
        $this->authorize('create', StudentFee::class);

        $count = app(GenerateStudentFees::class)->handle($academicClass);

        return redirect()->back()->with(
            'success',
            $count > 0
                ? "{$count} fee record(s) generated successfully."
                : 'No new fees to generate — all students already have fees for this class.',
        );
    }
}
