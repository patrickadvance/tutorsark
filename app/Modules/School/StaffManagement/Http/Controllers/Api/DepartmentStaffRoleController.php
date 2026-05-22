<?php

namespace App\Modules\School\StaffManagement\Http\Controllers\Api;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Models\ScopedRole;
use App\Models\User;
use App\Modules\School\StaffManagement\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentStaffRoleController extends Controller
{
    /**
     * Return the model-scoped role IDs for a user in a department.
     *
     * GET /api/staff-management/departments/{department}/staff/{user}/roles
     *
     * Response: { active: [1, 5, …], revoked: [3, …] }
     */
    public function __invoke(Request $request, Department $department, User $user): JsonResponse
    {
        $entries = ScopedRole::query()->where('roleable_type', MorphAlias::Department->value)
            ->where('roleable_id', $department->getKey())
            ->where('user_id', $user->id)
            ->get();

        return response()->json([
            'active'  => $entries->where('is_active', true)->pluck('role_id')->values(),
            'revoked' => $entries->where('is_active', false)->pluck('role_id')->values(),
        ]);
    }
}
