<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Permission;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all permissions from the enum
        $permissions = PermissionRegistry::cases();

        // Create each permission
        foreach ($permissions as $permissionEnum) {
            // Get the permission in the database (find by unique key, set metadata only on create)
            $permission = Permission::updateOrCreate(
                [
                    'name' => $permissionEnum->value,
                    'guard_name' => 'web',
                ],
                [
                    'description' => $permissionEnum->description(),
                    'is_default' => $permissionEnum->isDefault(),
                    'is_platform' => $permissionEnum->isPlatform(),
                ]
            );

            // Permissions with no module are not scoped to any module — skip module attachment
            if ($permissionEnum->module() === null) {
                continue;
            }

            // Ensure the module record exists
            $module = Module::firstOrCreate(
                [
                    'slug' => Str::slug($permissionEnum->module()->value),
                ],
                [
                    'name' => $permissionEnum->module()->label(),
                    'slug' => Str::slug($permissionEnum->module()->value),
                    'description' => $permissionEnum->module()->description(),
                    'active' => true,
                    'parent_id' => null,
                    'context' => [
                        'type' => 'system',
                        'seeded_at' => now()->toDateTimeString(),
                    ],
                ]
            );

            // Attach the permission to the module if not already attached
            if (! $module->permissions()->where('permissions.id', $permission->id)->exists()) {
                $module->permissions()->attach($permission->id);
            }
        }

        $this->command->info('Created '.count($permissions).' permissions.');
    }
}
