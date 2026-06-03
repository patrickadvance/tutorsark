<?php

namespace Database\Seeders;

use App\Enums\PlatformRole;
use App\Models\Role;
use App\Support\PlatformRolePermissionMap;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Platform roles belong to the central context (team = null). Spatie teams
     * mode uses school_id as the team key, so we must explicitly set it to null
     * before creating or looking up any platform role record.
     */
    public function run(): void
    {
        // Platform roles are global — not scoped to any tenant school.
        setPermissionsTeamId(null);

        $roles = PlatformRole::cases();

        foreach ($roles as $roleEnum) {
            $role = Role::firstOrCreate(
                [
                    'name' => $roleEnum->value,
                    'guard_name' => 'web',
                ],
                [
                    'description' => $roleEnum->description(),
                    'grant_mode' => $roleEnum->grantMode(),
                    'is_system' => true,
                ],
            );

            $permissions = PlatformRolePermissionMap::for($roleEnum);

            if (! empty($permissions)) {
                $role->syncPermissions($permissions);
            }
        }

        $this->command->info('Created '.count($roles).' platform roles.');
    }
}
