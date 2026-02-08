<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Permission;
use Illuminate\Support\Str;
use App\Enums\PermissionEnum;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all permissions from the enum
        $permissions = PermissionEnum::cases();

        // Create each permission
        foreach ($permissions as $permissionEnum) {
            // Ensure the module exists
            $module = Module::firstOrCreate(
                [
                    'name' => $permissionEnum->module()->label(),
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

            // Get the permission in the database
            $permission = Permission::firstOrCreate(
                [
                    'name' => $permissionEnum->value,
                    'guard_name' => 'web',
                    'description' => $permissionEnum->description(),
                    'is_default' => $permissionEnum->isDefault(),
                ]
            );

            // Attach the permission to the module if not already attached
            if (!$module->permissions->contains($permission->id)) {
                $module->permissions()->attach($permission->id);    
            }
        }

        $this->command->info('Created '.count($permissions).' permissions.');
    }
}
