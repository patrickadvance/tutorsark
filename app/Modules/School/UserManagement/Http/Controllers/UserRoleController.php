<?php

namespace App\Modules\School\UserManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserRoleController extends Controller
{
    use AuthorizesRequests;

    /**
     * Assign a global (tenant-wide) role to a user.
     *
     * Expects: { roles: [roleId] }
     * Additive — does not remove existing roles.
     * System roles cannot be assigned via this endpoint.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('assignRole', $user);

        $validated = $request->validate([
            'roles'   => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')->where('is_system', false)],
        ]);

        $roles = Role::whereIn('id', $validated['roles'])->get();

        foreach ($roles as $role) {
            $user->assignRole($role);
        }

        return redirect()->back()->with('success', 'Role assigned successfully.');
    }

    /**
     * Remove a global (tenant-wide) role from a user.
     *
     * System roles cannot be removed via this endpoint.
     */
    public function destroy(Request $request, User $user, Role $role): RedirectResponse
    {
        $this->authorize('assignRole', $user);

        abort_if($role->is_system, 403, 'System roles cannot be removed manually.');

        $user->removeRole($role);

        return redirect()->back()->with('success', 'Role removed successfully.');
    }
}
