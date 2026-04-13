<?php

namespace App\Modules\School\AuthorizationManagement\Http\Controllers;

use App\Models\Role;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Module;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Modules\School\AuthorizationManagement\Http\Requests\StoreRoleRequest;
use App\Modules\School\AuthorizationManagement\Http\Requests\UpdateRoleRequest;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = Role::withCount('permissions');

        // Search functionality
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('description', 'like', '%' . $request->search . '%');
        }

        // Filter by permissions (has permissions or not)
        if ($request->filled('permissions_filter')) {
            $permissionsFilter = $request->permissions_filter;
            if ($permissionsFilter === 'with_permissions') {
                $query->has('permissions');
            } elseif ($permissionsFilter === 'without_permissions') {
                $query->doesntHave('permissions');
            } elseif ($permissionsFilter === 'many_permissions') {
                $query->has('permissions', '>=', 5);
            }
        }

        // Filter by permission module
        if ($request->filled('module_filter')) {
            $moduleId = $request->module_filter;
            $query->whereHas('permissions', function ($permissionQuery) use ($moduleId) {
                $permissionQuery->whereHas('modules', function ($moduleQuery) use ($moduleId) {
                    $moduleQuery->where('modules.id', $moduleId);
                });
            });
        }

        // Sorting
        $allowedSortFields = ['name', 'created_at', 'permissions_count'];
        $sortField = in_array($request->get('sort'), $allowedSortFields) ? $request->get('sort') : 'name';
        $sortDirection = $request->get('direction') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sortField, $sortDirection);

        $roles = $query->paginate(10)->withQueryString();

        return Inertia::render('school/modules/authorization-management/roles/Index', [
            'roles' => $roles,
            'filters' => $request->only(['search', 'sort', 'direction', 'permissions_filter', 'module_filter']),
            'modules' => Module::active()
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('school/modules/authorization-management/roles/Form');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRoleRequest $request)
    {
        $role = Role::create($request->validated());

        if ($request->validated()['permissions'] ?? null) {
            $role->givePermissionTo($request->validated()['permissions']);
        }

        return redirect()
            ->route('school.authorization-management.roles.index')
            ->with('success', 'Role created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Role $role): Response
    {
        $role->load('permissions');

        return Inertia::render('school/modules/authorization-management/roles/Show', [
            'role' => $role,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Role $role): Response
    {
        $role->load('permissions');

        return Inertia::render('school/modules/authorization-management/roles/Form', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'permissions' => $role->permissions,
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRoleRequest $request, Role $role)
    {
        // System roles cannot be renamed or have their description changed
        if (! $role->is_system) {
            // Check for policy to update non system role details
            $this->authorize('update', $role);
            $role->update($request->safe()->only(['name', 'description']));
        }

        // Sync permissions for all roles, including system roles
        $role->syncPermissions($request->validated()['permissions'] ?? []);

        return redirect()
            ->route('school.authorization-management.roles.index')
            ->with('success', 'Role updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role)
    {
        $this->authorize('delete', $role);

        // Check if role is being used by users
        if ($role->users()->count() > 0) {
            return back()->with('error', 'Cannot delete role that is assigned to users.');
        }

        $role->delete();

        return back()->with('success', 'Role deleted successfully.');
    }
}
