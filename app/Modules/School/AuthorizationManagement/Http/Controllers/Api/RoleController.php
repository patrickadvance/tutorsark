<?php

namespace App\Modules\School\AuthorizationManagement\Http\Controllers\Api;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

class RoleController extends Controller
{
    /**
     * Return all roles for API consumption.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $roles = Role::select('id', 'name', 'description')
            ->orderBy('name')
            ->get();

        return response()->json($roles);
    }
}
