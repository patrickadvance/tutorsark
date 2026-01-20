<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Models\Permission;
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
            Permission::firstOrCreate(
                [
                    'name' => $permissionEnum->value,
                    'guard_name' => 'web',
                ]
            );
        }

        $this->command->info('Created '.count($permissions).' permissions.');
    }
}
