<?php

namespace App\Modules\School\StaffManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\StaffManagement\Actions\CreateDepartment;
use App\Modules\School\StaffManagement\Actions\UpdateDepartment;
use App\Modules\School\StaffManagement\Enums\DepartmentStatus;
use App\Modules\School\StaffManagement\Http\Requests\StoreDepartmentRequest;
use App\Modules\School\StaffManagement\Http\Requests\UpdateDepartmentRequest;
use App\Modules\School\StaffManagement\Models\Department;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of departments.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Department::class);

        $query = Department::withCount('staff');

        // Search
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('code', 'like', '%'.$request->search.'%')
                    ->orWhere('description', 'like', '%'.$request->search.'%');
            });
        }

        // Filter by status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Sorting
        $sortField = $request->get('sort', 'name');
        $sortDirection = $request->get('direction', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $departments = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/staff-management/departments/Index', [
            'departments' => $departments,
            'statuses' => DepartmentStatus::options(),
            'filters' => $request->only(['search', 'status', 'sort', 'direction']),
        ]);
    }

    /**
     * Store a newly created department.
     */
    public function store(StoreDepartmentRequest $request, CreateDepartment $action): RedirectResponse
    {
        $this->authorize('create', Department::class);

        $action->handle($request->validated());

        return redirect()->back()->with('success', 'Department created successfully.');
    }

    /**
     * Display the specified department.
     */
    public function show(Department $department): Response
    {
        $this->authorize('view', $department);

        $department->loadCount('staff')->load('hod');

        return Inertia::render('school/modules/staff-management/departments/Show', [
            'department' => array_merge($department->toArray(), [
                'hod' => $department->hod ? ['id' => $department->hod->id, 'name' => $department->hod->name] : null,
            ]),
            'statuses' => DepartmentStatus::options(),
        ]);
    }

    /**
     * Update the specified department.
     */
    public function update(UpdateDepartmentRequest $request, Department $department, UpdateDepartment $action): RedirectResponse
    {
        $this->authorize('update', $department);

        $action->handle($department, $request->validated());

        return redirect()->back()->with('success', 'Department updated successfully.');
    }

    /**
     * Change the status of the specified department.
     */
    public function changeStatus(Request $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(DepartmentStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $department->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        return redirect()->back()->with('success', 'Department status updated successfully.');
    }
}
