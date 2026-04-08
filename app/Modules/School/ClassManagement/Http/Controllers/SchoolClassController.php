<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Actions\CreateSchoolClass;
use App\Modules\School\ClassManagement\Actions\UpdateSchoolClass;
use App\Modules\School\ClassManagement\Http\Requests\StoreSchoolClassRequest;
use App\Modules\School\ClassManagement\Http\Requests\UpdateSchoolClassRequest;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
class SchoolClassController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', SchoolClass::class);

        $query = SchoolClass::with('division')->withCount('arms');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('division') && $request->division !== 'all') {
            $query->where('division_id', $request->division);
        }

        $allowedSort   = ['name', 'code', 'level', 'created_at'];
        $sortField     = in_array($request->get('sort'), $allowedSort, true) ? $request->get('sort') : 'level';
        $sortDirection = $request->get('direction') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sortField, $sortDirection);

        $classes   = $query->paginate(15)->withQueryString();
        $divisions = Division::orderBy('order')->get(['id', 'name']);

        return Inertia::render('school/modules/class-management/classes/Index', [
            'classes'   => $classes,
            'divisions' => $divisions,
            'filters'   => $request->only(['search', 'division', 'sort', 'direction']),
        ]);
    }

    public function store(StoreSchoolClassRequest $request, CreateSchoolClass $action): RedirectResponse
    {
        $this->authorize('create', SchoolClass::class);

        $divisionId = $request->validated()['division_id'];

        $created = DB::transaction(function () use ($request, $action, $divisionId): bool {
            if (SchoolClass::where('division_id', $divisionId)->lockForUpdate()->count() >= 6) {
                return false;
            }
            $action->handle($request->validated());
            return true;
        });

        if (! $created) {
            return back()->with('error', 'A division cannot have more than 6 classes.');
        }

        return redirect()->back()
            ->with('success', 'Class created successfully.');
    }

    public function show(SchoolClass $school_class): Response
    {
        $this->authorize('view', $school_class);

        $school_class->load(['division', 'arms']);
        $school_class->loadCount('arms');

        return Inertia::render('school/modules/class-management/classes/Show', [
            'schoolClass' => $school_class,
        ]);
    }

    public function update(
        UpdateSchoolClassRequest $request,
        SchoolClass              $school_class,
        UpdateSchoolClass        $action
    ): RedirectResponse {
        $this->authorize('update', $school_class);

        $action->handle($school_class, $request->validated());

        return redirect()->back()
            ->with('success', 'Class updated successfully.');
    }
}
