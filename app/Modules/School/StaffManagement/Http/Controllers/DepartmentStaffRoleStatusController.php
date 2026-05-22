<?php

namespace App\Modules\School\StaffManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Enums\ScopedRoleStatus;
use App\Http\Controllers\Controller;
use App\Models\ScopedRole;
use App\Models\User;
use App\Modules\School\StaffManagement\Models\Department;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DepartmentStaffRoleStatusController extends Controller
{
    use AuthorizesRequests;

    /**
     * Change the status of a model-scoped role assignment.
     */
    public function update(Request $request, Department $department, User $user, ScopedRole $scopedRole): RedirectResponse
    {
        $this->authorize('update', $department);

        // Ensure the scoped role belongs to this department and user
        abort_unless(
            $scopedRole->user_id === $user->id
            && $scopedRole->roleable_type === MorphAlias::Department->value
            && $scopedRole->roleable_id == $department->getKey(),
            404,
            'Role assignment not found for this department and user.'
        );

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ScopedRoleStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $scopedRole->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        return redirect()->back()->with('success', 'Role status updated successfully.');
    }
}
