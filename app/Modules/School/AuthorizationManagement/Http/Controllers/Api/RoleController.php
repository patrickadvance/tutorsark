<?php

namespace App\Modules\School\AuthorizationManagement\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    /**
     * Return all roles for API consumption.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $roles = Role::select('id', 'name', 'description')
            ->where('school_id', getPermissionsTeamId())
            ->orderBy('name', 'asc')
            ->get();

        return response()->json($roles);
    }
}
