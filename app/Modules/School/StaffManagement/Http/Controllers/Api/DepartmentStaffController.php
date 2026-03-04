<?php

namespace App\Modules\School\StaffManagement\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\StaffManagement\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentStaffController extends Controller
{
    /**
     * Search staff members not already in the given department.
     */
    public function __invoke(Request $request, Department $department): JsonResponse
    {
        $query = User::select('users.id', 'users.name', 'users.email')
            ->whereHas('staffProfile')
            ->whereDoesntHave('departments', fn ($q) => $q->where('departments.id', $department->id));

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('name')->limit(50)->get();

        return response()->json($users);
    }
}
