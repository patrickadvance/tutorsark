<?php

namespace App\Modules\School\StaffManagement\Http\Controllers;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Modules\School\StaffManagement\Models\Department;
use App\Notifications\SchoolUserNotification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentStaffRoleController extends Controller
{
    use AuthorizesRequests;

    /**
     * Assign model-scoped roles to a staff member within a department.
     *
     * Expects: { roles: [roleId] }
     * Adds the given role(s) without affecting existing assignments.
     * Only roles that the department itself holds (via Spatie) are allowed.
     */
    public function update(Request $request, Department $department, User $user): RedirectResponse
    {
        $this->authorize('update', $department);

        // Ensure user actually belongs to this department
        abort_unless(
            $department->users()->where('users.id', $user->id)->exists(),
            404,
            'Staff member is not assigned to this department.'
        );

        // Only the department's own roles are assignable
        $allowedRoleIds = $department->roles->pluck('id')->toArray();

        $validated = $request->validate([
            'roles'   => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::in($allowedRoleIds)],
        ]);

        // Resolve Role models from validated IDs
        $roles = Role::whereIn('id', $validated['roles'])->get()->all();

        $user->assignScopedRole($roles, $department);

        // Notify the user about their new role(s)
        $roleNames = collect($roles)->pluck('name')->join(', ');
        $user->notify(new SchoolUserNotification(
            title: 'New Role Assigned',
            message: "You have been assigned the role of {$roleNames} in {$department->name}.",
            type: NotificationType::INFO,
        ));

        return redirect()->back()->with('success', 'Role assigned successfully.');
    }

    /**
     * Remove all model-scoped roles for a staff member within a department.
     * Roles are revoked (deactivated), not deleted.
     */
    public function destroy(Request $request, Department $department, User $user): RedirectResponse
    {
        $this->authorize('update', $department);

        abort_unless(
            $department->users()->where('users.id', $user->id)->exists(),
            404,
            'Staff member is not assigned to this department.'
        );

        $user->syncScopedRoles([], $department);

        return redirect()->back()->with('success', 'All department roles revoked.');
    }
}
