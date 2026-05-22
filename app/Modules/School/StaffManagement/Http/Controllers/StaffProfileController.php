<?php

namespace App\Modules\School\StaffManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\StaffManagement\Actions\CreateStaffProfile;
use App\Modules\School\StaffManagement\Actions\UpdateStaffProfile;
use App\Modules\School\StaffManagement\Enums\EmploymentType;
use App\Modules\School\StaffManagement\Enums\StaffProfileStatus;
use App\Modules\School\StaffManagement\Http\Requests\StoreStaffProfileRequest;
use App\Modules\School\StaffManagement\Http\Requests\UpdateStaffProfileRequest;
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StaffManagement\Notifications\StaffAddedNotification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StaffProfileController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of staff profiles.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', StaffProfile::class);

        $query = StaffProfile::with(['user.departments', 'primaryDepartment']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('staff_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by employment type
        if ($request->filled('employment_type') && $request->employment_type !== 'all') {
            $query->where('employment_type', $request->employment_type);
        }

        // Filter by department
        if ($request->filled('department') && $request->department !== 'all') {
            $query->whereHas('user.departments', fn ($q) => $q->where('departments.id', $request->department));
        }

        // Sorting
        $sortField = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $staffProfiles = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/staff-management/staff/Index', [
            'staffProfiles' => $staffProfiles,
            'statuses' => StaffProfileStatus::options(),
            'employmentTypes' => EmploymentType::options(),
            'departments' => Department::active()->orderBy('name')->get(['id', 'uuid', 'name', 'code']),
            'filters' => $request->only(['search', 'status', 'employment_type', 'department', 'sort', 'direction']),
        ]);
    }

    /**
     * Store a newly created staff profile.
     */
    public function store(StoreStaffProfileRequest $request, CreateStaffProfile $action): RedirectResponse
    {
        $this->authorize('create', StaffProfile::class);

        $validated = $request->validated();
        $departmentId = $validated['primary_department_id'] ?? null;
        unset($validated['primary_department_id']);

        $validated['status'] = StaffProfileStatus::ACTIVE->value;
        $validated['status_by'] = Auth::id();
        $validated['status_at'] = now();

        $staffProfile = $action->handle($validated, $departmentId);

        // Notify the user they've been added as staff
        $staffProfile->load('user.departments');
        
        $user = User::findOrFail($validated['user_id']);
        optional($user)->notify(new StaffAddedNotification($staffProfile));

        return redirect()->back()->with('success', 'Staff profile created successfully.');
    }

    /**
     * Display the specified staff profile.
     */
    public function show(StaffProfile $staff): Response
    {
        $this->authorize('view', $staff);

        $staff->load(['user.departments', 'primaryDepartment', 'statusChangedBy', 'documents.requirement', 'documents.uploader', 'idCard']);

        $documentRequirements = \App\Models\DocumentRequirement::query()
            ->active()
            ->forModel(MorphAlias::StaffProfile->value)
            ->orderBy('sort_order', 'asc')
            ->get();

        return Inertia::render('school/modules/staff-management/staff/Show', [
            'staffProfile'         => $staff,
            'statuses'             => StaffProfileStatus::options(),
            'employmentTypes'      => EmploymentType::options(),
            'departments'          => Department::active()->orderBy('name')->get(['id', 'uuid', 'name', 'code']),
            'documents'            => $staff->documents,
            'documentRequirements' => $documentRequirements,
        ]);
    }

    /**
     * Update the specified staff profile.
     */
    public function update(UpdateStaffProfileRequest $request, StaffProfile $staff, UpdateStaffProfile $action): RedirectResponse
    {
        $this->authorize('update', $staff);

        $action->handle($staff, $request->validated());

        return redirect()->back()->with('success', 'Staff profile updated successfully.');
    }

    /**
     * Change the status of the specified staff profile.
     */
    public function changeStatus(Request $request, StaffProfile $staff): RedirectResponse
    {
        $this->authorize('update', $staff);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(StaffProfileStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $staff->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        return redirect()->back()->with('success', 'Staff status updated successfully.');
    }
}
