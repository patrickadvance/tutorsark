<?php

namespace App\Modules\School\StaffManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Modules\School\StaffManagement\Models\Department;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentRoleController extends Controller
{
    use AuthorizesRequests;

    /**
     * Sync the Spatie roles assigned to the department itself.
     *
     * These are the roles that become *available* for assignment to
     * staff members within this department via model-scoped roles.
     *
     * Expects: { roles: [roleId, roleId, …] }
     */
    public function update(Request $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $validated = $request->validate([
            'roles'   => ['present', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $roles = Role::whereIn('id', $validated['roles'])->get();

        $department->syncRoles($roles);

        return redirect()->back()->with('success', 'Department roles updated.');
    }
}
