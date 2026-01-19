<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Enums\PermissionEnum;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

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

        $this->command->info('Created ' . count($permissions) . ' permissions.');
    }
}
