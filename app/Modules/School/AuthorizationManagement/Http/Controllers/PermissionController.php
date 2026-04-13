<?php

namespace App\Modules\School\AuthorizationManagement\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Module;
use App\Models\Permission;
use App\Support\PermissionRegistry;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class PermissionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = Permission::withCount('roles')->where('is_platform', false);
        
        // Filter by has roles
        if ($request->filled('has_roles') && $request->has_roles === 'true') {
            $query->has('roles');
        } elseif ($request->filled('has_roles') && $request->has_roles === 'false') {
            $query->doesntHave('roles');
        }
        
        // Filter by default/custom permissions
        if ($request->filled('default_filter') && $request->default_filter === 'true') {
            $query->where('is_default', true);
        } elseif ($request->filled('default_filter') && $request->default_filter === 'false') {
            $query->where('is_default', false);
        } 

        // Filter by module
        if ($request->filled('module_filter')) {
            $moduleId = $request->module_filter;
            $query->whereHas('modules', function ($moduleQuery) use ($moduleId) {
                $moduleQuery->where('modules.id', $moduleId);
            });
        }

        // Search functionality
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        $allowedSortFields = ['name', 'created_at', 'roles_count'];
        $sortField = in_array($request->get('sort'), $allowedSortFields) ? $request->get('sort') : 'name';
        $sortDirection = $request->get('direction') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sortField, $sortDirection);

        $permissions = $query->paginate(10)->withQueryString();

        // Get permissions grouped by module from enum
        $groupedPermissions = PermissionRegistry::schoolAssignableGroupedByModule();

        return Inertia::render('school/modules/authorization-management/permissions/Index', [
            'permissions' => $permissions,
            'groupedPermissions' => $groupedPermissions,
            'filters' => $request->only(['search', 'sort', 'direction', 'default_filter', 'has_roles', 'module_filter']),
            'modules' => Module::active()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Permission $permission): Response
    {
        $permission->load(['roles', 'modules']);

        return Inertia::render('school/modules/authorization-management/permissions/Show', [
            'permission' => $permission,
        ]);
    }
}
