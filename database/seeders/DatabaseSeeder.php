<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PermissionSeeder;
use Spatie\Permission\PermissionRegistrar;
use Database\Seeders\Auth\Passport\ClientSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create default categories
        $this->call(CategorySeeder::class);

        // Create a personal access client using Laravel Passport if it doesn't exist
        $this->call(ClientSeeder::class);
        
        // Seeding the default permissions
        $this->call(PermissionSeeder::class);

        // Seeding the default roles
        $this->call(RoleSeeder::class);
    }
}
