<?php

namespace App\Modules\School\StaffManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\StaffManagement\Enums\EmploymentType;
use App\Modules\School\StaffManagement\Enums\StaffProfileStatus;
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentStaffController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display staff members belonging to a department.
     */
    public function index(Request $request, Department $department): Response
    {
        $this->authorize('view', $department);
        $this->authorize('viewAny', StaffProfile::class);

        $query = StaffProfile::with(['user.departments'])
            ->whereHas('user.departments', fn ($q) => $q->where('departments.id', $department->id));

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('staff_no', 'like', "%{$search}%")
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

        // Sorting
        $sortField = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $staffProfiles = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/staff-management/departments/staff/Index', [
            'department' => $department,
            'staffProfiles' => $staffProfiles,
            'statuses' => StaffProfileStatus::options(),
            'employmentTypes' => EmploymentType::options(),
            'filters' => $request->only(['search', 'status', 'employment_type', 'sort', 'direction']),
        ]);
    }

    /**
     * Attach a staff member (user) to the department.
     */
    public function store(Request $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::findOrFail($validated['user_id']);

        // Ensure the user has a staff profile
        abort_unless($user->staffProfile, 422, 'User does not have a staff profile.');

        $department->users()->syncWithoutDetaching([$user->id]);

        return redirect()->back()->with('success', 'Staff member added to department.');
    }

}
