<?php

namespace App\Modules\School\StaffManagement\Http\Controllers;

use App\Enums\ModelRoleStatus;
use App\Http\Controllers\Controller;
use App\Models\ModelRole;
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
    public function update(Request $request, Department $department, User $user, ModelRole $modelRole): RedirectResponse
    {
        $this->authorize('update', $department);

        // Ensure the model role belongs to this department and user
        abort_unless(
            $modelRole->user_id === $user->id
            && $modelRole->roleable_type === $department->getMorphClass()
            && $modelRole->roleable_id === $department->getKey(),
            404,
            'Role assignment not found for this department and user.'
        );

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ModelRoleStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $modelRole->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        return redirect()->back()->with('success', 'Role status updated successfully.');
    }
}
