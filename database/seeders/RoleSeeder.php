<?php

namespace Database\Seeders;

use App\Enums\PlatformRole;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all central roles from the enum
        $roles = PlatformRole::cases();

        // Create each central role
        foreach ($roles as $roleEnum) {
            Role::firstOrCreate(
                [
                    'name' => $roleEnum->value,
                    'guard_name' => 'web',
                    'description' => $roleEnum->description(),
                ]
            );
        }

        $this->command->info('Created '.count($roles).' central roles.');
    }
}
