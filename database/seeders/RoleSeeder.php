<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all central roles from the enum
        $roles = RoleEnum::cases();

        // Create each central role
        foreach ($roles as $roleEnum) {
            Role::firstOrCreate(
                [
                    'name' => $roleEnum->value,
                    'guard_name' => 'web',
                ]
            );
        }

        $this->command->info('Created ' . count($roles) . ' central roles.');
    }
}
