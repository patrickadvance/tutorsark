<?php

namespace App\Modules\School\FeesManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\FeesManagement\Actions\CreateFeeStructure;
use App\Modules\School\FeesManagement\Http\Requests\FeeStructureRequest;
use App\Modules\School\FeesManagement\Models\FeeStructure;
use App\Modules\School\FeesManagement\Models\FeeType;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FeeStructureController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', FeeStructure::class);

        $query = FeeStructure::with(['feeType', 'academicSession', 'term', 'schoolClass']);

        if ($request->filled('search')) {
            $query->whereHas('feeType', fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'));
        }

        if ($request->filled('academic_session') && $request->academic_session !== 'all') {
            $query->where('academic_session_id', $request->academic_session);
        }

        if ($request->filled('term') && $request->term !== 'all') {
            $query->where('term_id', $request->term);
        }

        if ($request->filled('school_class') && $request->school_class !== 'all') {
            $query->where('school_class_id', $request->school_class);
        }

        $query->orderByDesc('created_at');

        $feeStructures = $query->paginate(20)->withQueryString();

        return Inertia::render('school/modules/fees-management/fee-structures/Index', [
            'feeStructures'   => $feeStructures,
            'filters'         => $request->only(['search', 'academic_session', 'term', 'school_class']),
            'feeTypes'        => FeeType::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'academicSessions'=> AcademicSession::orderByDesc('year')->get(['id', 'name']),
            'terms'           => Term::orderBy('position')->get(['id', 'name', 'academic_session_id']),
            'schoolClasses'   => SchoolClass::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(FeeStructureRequest $request, CreateFeeStructure $action): RedirectResponse
    {
        $this->authorize('create', FeeStructure::class);

        $action->handle($request->validated());

        return redirect()->route('school.fees-management.fee-structures.index')
            ->with('success', 'Fee structure created successfully.');
    }

}
