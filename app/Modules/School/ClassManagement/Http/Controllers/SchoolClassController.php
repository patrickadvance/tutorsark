<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Actions\CreateSchoolClass;
use App\Modules\School\ClassManagement\Actions\UpdateSchoolClass;
use App\Modules\School\ClassManagement\Http\Requests\StoreSchoolClassRequest;
use App\Modules\School\ClassManagement\Http\Requests\UpdateSchoolClassRequest;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $sortField     = $request->get('sort', 'level');
        $sortDirection = $request->get('direction', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $classes   = $query->paginate(15)->withQueryString();
        $divisions = Division::orderBy('order')->get(['id', 'name']);

        return Inertia::render('school/modules/class-management/classes/Index', [
            'classes'   => $classes,
            'divisions' => $divisions,
            'filters'   => $request->only(['search', 'division', 'sort', 'direction']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', SchoolClass::class);

        $divisions = Division::orderBy('order')->get(['id', 'name', 'code']);

        return Inertia::render('school/modules/class-management/classes/Form', [
            'divisions' => $divisions,
        ]);
    }

    public function store(StoreSchoolClassRequest $request, CreateSchoolClass $action): RedirectResponse
    {
        $this->authorize('create', SchoolClass::class);

        $action->handle($request->validated());

        return redirect()->route('school.class-management.school-classes.index')
            ->with('success', 'Class created successfully.');
    }

    public function show(SchoolClass $school_class): Response
    {
        $this->authorize('view', $school_class);

        $school_class->load(['division', 'arms.classRoom']);
        $school_class->loadCount('arms');

        $assignedRoomIds = ClassArm::whereNotNull('class_room_id')
            ->pluck('class_room_id');

        $rooms = ClassRoom::orderBy('name')
            ->whereNotIn('id', $assignedRoomIds)
            ->get(['id', 'name', 'code']);

        return Inertia::render('school/modules/class-management/classes/Show', [
            'schoolClass' => $school_class,
            'rooms'       => $rooms,
        ]);
    }

    public function edit(SchoolClass $school_class): Response
    {
        $this->authorize('update', $school_class);

        $divisions = Division::orderBy('order')->get(['id', 'name', 'code']);

        return Inertia::render('school/modules/class-management/classes/Form', [
            'schoolClass' => $school_class,
            'divisions'   => $divisions,
        ]);
    }

    public function update(
        UpdateSchoolClassRequest $request,
        SchoolClass              $school_class,
        UpdateSchoolClass        $action
    ): RedirectResponse {
        $this->authorize('update', $school_class);

        $action->handle($school_class, $request->validated());

        return redirect()->route('school.class-management.school-classes.index')
            ->with('success', 'Class updated successfully.');
    }

    public function destroy(SchoolClass $school_class): RedirectResponse
    {
        $this->authorize('delete', $school_class);

        if ($school_class->arms()->count() > 0) {
            return back()->with('error', 'Cannot delete a class that has arms assigned to it.');
        }

        $school_class->delete();

        return redirect()->route('school.class-management.school-classes.index')
            ->with('success', 'Class deleted successfully.');
    }
}
