<?php

namespace App\Modules\School\SessionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\FeesManagement\Models\FeeStructure;
use App\Modules\School\FeesManagement\Models\FeeType;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SessionSchoolClassFeeController extends Controller
{
    use AuthorizesRequests;

    public function index(AcademicSession $session, SchoolClass $schoolClass, Term $term): Response
    {
        $this->authorize('viewAny', FeeStructure::class);

        abort_unless($term->academic_session_id === $session->id, 404);

        $sessionTerms = Term::where('academic_session_id', $session->id)
            ->orderBy('position')
            ->get(['id', 'uuid', 'name', 'position']);

        $feeStructures = FeeStructure::where('academic_session_id', $session->id)
            ->where('school_class_id', $schoolClass->id)
            ->where('term_id', $term->id)
            ->with(['feeType'])
            ->orderBy('is_optional')
            ->orderBy('id')
            ->get()
            ->map(fn (FeeStructure $fs) => [
                'uuid'        => $fs->uuid,
                'fee_type_id' => $fs->fee_type_id,
                'fee_type'    => $fs->feeType?->name,
                'amount'      => $fs->amount,
                'description' => $fs->description,
                'is_optional' => $fs->is_optional,
            ]);

        $feeTypes = FeeType::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return Inertia::render('school/modules/session-management/sessions/school-classes/terms/fee-structures/Index', [
            'session'      => [
                'uuid' => $session->uuid,
                'name' => $session->name,
            ],
            'schoolClass'  => [
                'uuid' => $schoolClass->uuid,
                'name' => $schoolClass->name,
            ],
            'term'         => [
                'uuid' => $term->uuid,
                'name' => $term->name,
            ],
            'sessionTerms'  => $sessionTerms,
            'feeStructures' => $feeStructures,
            'feeTypes'      => $feeTypes,
        ]);
    }

    public function store(Request $request, AcademicSession $session, SchoolClass $schoolClass, Term $term): RedirectResponse
    {
        $this->authorize('create', FeeStructure::class);

        abort_unless($term->academic_session_id === $session->id, 404);

        $schoolId = tenant('id');

        $validated = $request->validate([
            'fee_type_id' => [
                'required', 'integer',
                Rule::exists('fee_types', 'id')->where(function ($query) use ($schoolId) {
                    $query->where('school_id', $schoolId)->orWhere('is_system', true);
                }),
                Rule::unique('fee_structures')
                    ->where('school_id', $schoolId)
                    ->where('academic_session_id', $session->id)
                    ->where('term_id', $term->id)
                    ->where('school_class_id', $schoolClass->id)
                    ->whereNull('deleted_at'),
            ],
            'amount'      => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_optional' => ['boolean'],
        ], [
            'fee_type_id.unique' => 'A fee structure for this fee type already exists for this term and class.',
        ]);

        FeeStructure::create(array_merge($validated, [
            'school_id'           => $schoolId,
            'academic_session_id' => $session->id,
            'term_id'             => $term->id,
            'school_class_id'     => $schoolClass->id,
        ]));

        return redirect()->back()->with('success', 'Fee structure added successfully.');
    }
}
