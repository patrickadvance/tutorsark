<?php

namespace App\Modules\School\StaffManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Enums\ScopedRoleStatus;
use App\Http\Controllers\Controller;
use App\Models\ScopedRole;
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

    /** Sortable columns on staff_profiles. */
    private const SORTABLE = ['staff_number', 'date_employed', 'created_at'];

    /**
     * Display staff members belonging to a department.
     */
    public function index(Request $request, Department $department): Response
    {
        $this->authorize('view', $department);
        $this->authorize('viewAny', StaffProfile::class);

        $query = StaffProfile::with([
                'user',
                'user.scopedRoleEntries' => fn ($q) => $q
                    ->where('roleable_type', MorphAlias::Department->value)
                    ->where('roleable_id', $department->getKey())
                    ->with('role:id,name'),
            ])
            ->whereIn('user_id', $department->staff()->select('users.id'));

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('staff_number', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($uq) => $uq
                      ->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%"));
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

        // Sorting — only allow known columns to prevent SQL injection
        $sortField = in_array($request->get('sort'), self::SORTABLE, true)
            ? $request->get('sort')
            : 'created_at';
        $sortDirection = $request->get('direction') === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortField, $sortDirection);

        $staffProfiles = $query->paginate(15)->withQueryString();

        // Extract model-scoped role data from eager-loaded relationships
        $scopedRolesByUser = $staffProfiles->getCollection()
            ->filter(fn ($sp) => $sp->user)
            ->mapWithKeys(fn ($sp) => [
                $sp->user->id => $sp->user->scopedRoleEntries->map(fn (ScopedRole $mr) => [
                    'id' => $mr->id,
                    'role_id' => $mr->role_id,
                    'status' => $mr->status->value,
                    'role' => $mr->role ? ['id' => $mr->role->id, 'name' => $mr->role->name] : null,
                ])->values(),
            ])
            ->filter(fn ($entries) => $entries->isNotEmpty());

        // Active role IDs for filtering in the assign dialog
        $activeRolesByUser = $scopedRolesByUser->map(
            fn ($entries) => $entries->where('status', 'active')->pluck('role_id')->values(),
        );

        // Only the department's own Spatie roles are assignable
        $roles = $department->roles()->select('roles.id', 'roles.name')->orderBy('roles.name')->get();

        return Inertia::render('school/modules/staff-management/departments/staff/Index', [
            'department' => $department,
            'staffProfiles' => $staffProfiles,
            'statuses' => StaffProfileStatus::options(),
            'employmentTypes' => EmploymentType::options(),
            'scopedRoleStatuses' => ScopedRoleStatus::options(),
            'filters' => $request->only(['search', 'status', 'employment_type', 'sort', 'direction']),
            'roles' => $roles,
            'activeRolesByUser' => $activeRolesByUser,
            'scopedRolesByUser' => $scopedRolesByUser,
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

        abort_unless((bool) $user->staffProfile, 422, 'User does not have a staff profile.');

        // Prevent re-attaching if already in department
        if ($department->users()->where('users.id', $user->id)->exists()) {
            return redirect()->back()->with('info', 'Staff member is already in this department.');
        }

        $department->users()->attach($user->id);

        return redirect()->back()->with('success', 'Staff member added to department.');
    }
}
