<?php

namespace App\Http\Controllers\Staff;

use App\Enums\PlatformRole;
use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionRegistry;
use App\Support\PlatformRolePermissionMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PlatformRoleController extends Controller
{
    public function index(): Response
    {

        // Build an enum lookup keyed by role name for metadata
        $enumMap = collect(PlatformRole::cases())->keyBy(fn (PlatformRole $r) => $r->value);

        $roles = Role::withoutTenancy()
            ->whereNull('school_id')
            ->whereIn('name', $enumMap->keys())
            ->withCount('permissions')
            ->get()
            ->map(function (Role $role) use ($enumMap) {
                /** @var PlatformRole $roleEnum */
                $roleEnum = $enumMap->get($role->name);

                return [
                    'value' => $role->name,
                    'label' => $roleEnum?->label() ?? $role->name,
                    'description' => $roleEnum?->description() ?? '',
                    'grant_mode' => $roleEnum?->grantMode()->value ?? 'direct',
                    'permissions_count' => $role->permissions_count,
                ];
            })
            ->values();

        return Inertia::render('staff/platform-roles/Index', [
            'roles' => $roles,
        ]);
    }

    public function show(string $role): Response
    {
        $roleEnum = PlatformRole::tryFrom($role) ?? abort(404);

        $dbRole = Role::withoutTenancy()
            ->whereNull('school_id')
            ->where('name', $roleEnum->value)
            ->firstOrFail();

        $assignedPermissions = $dbRole->permissions()->pluck('name')->all();

        // Build registry lookup: permission value => [group, description]
        $registryLookup = [];
        foreach (PermissionRegistry::platformCases() as $perm) {
            $shortName = (new \ReflectionClass($perm))->getShortName();
            $groupLabel = trim(preg_replace('/([A-Z])/', ' $1', preg_replace('/Permissions$/', '', $shortName)));
            $registryLookup[$perm->value] = [
                'group' => $groupLabel,
                'description' => $perm->description(),
            ];
        }

        // Source of truth: only permissions actually seeded in the DB
        $dbPermissions = Permission::query()->where('is_platform', true)
            ->orderBy('name', 'asc')
            ->pluck('name')
            ->all();

        // Group DB permissions using registry metadata for labels/descriptions
        $groups = [];
        foreach ($dbPermissions as $name) {
            $meta = $registryLookup[$name] ?? ['group' => 'Other', 'description' => $name];
            $groups[$meta['group']][] = [
                'value' => $name,
                'description' => $meta['description'],
            ];
        }

        $permissionGroups = collect($groups)
            ->map(fn ($permissions, $group) => [
                'group' => $group,
                'permissions' => $permissions,
            ])
            ->values()
            ->all();

        // Only surface defaults that are actually seeded
        $dbPermissionSet = array_flip($dbPermissions);
        $defaultPermissions = array_values(array_filter(
            PlatformRolePermissionMap::for($roleEnum),
            fn (string $v) => isset($dbPermissionSet[$v]),
        ));

        return Inertia::render('staff/platform-roles/Show', [
            'role' => [
                'value' => $roleEnum->value,
                'label' => $roleEnum->label(),
                'description' => $roleEnum->description(),
                'grant_mode' => $roleEnum->grantMode()->value,
            ],
            'permissionGroups' => $permissionGroups,
            'assignedPermissions' => $assignedPermissions,
            'defaultPermissions' => $defaultPermissions,
        ]);
    }

    public function update(Request $request, string $role): RedirectResponse
    {
        $roleEnum = PlatformRole::tryFrom($role) ?? abort(404);

        $dbRole = Role::withoutTenancy()
            ->whereNull('school_id')
            ->where('name', $roleEnum->value)
            ->firstOrFail();

        // Validate only against permissions that actually exist in the DB
        $validValues = Permission::query()->where('is_platform', true)->pluck('name')->all();

        $validated = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::in($validValues)],
        ]);

        $dbRole->syncPermissions($validated['permissions']);

        return back()->with('success', "{$roleEnum->label()} permissions updated.");
    }

    public function reset(string $role): RedirectResponse
    {
        $roleEnum = PlatformRole::tryFrom($role) ?? abort(404);

        $dbRole = Role::withoutTenancy()
            ->whereNull('school_id')
            ->where('name', $roleEnum->value)
            ->firstOrFail();

        $dbRole->syncPermissions(PlatformRolePermissionMap::for($roleEnum));

        return back()->with('success', "{$roleEnum->label()} permissions reset to defaults.");
    }
}
