<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Enums\PlatformRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create default modules
        $this->call(ModuleSeeder::class);

        // Seeding the default permissions
        $this->call(PermissionSeeder::class);

        // Seeding the default roles
        $this->call(RoleSeeder::class);

        // Seeding the default city weathers
        $this->call(CityWeatherSeeder::class);

        // Seeding the default input types for form management
        $this->call(InputTypeSeeder::class);

        // Seeding the system-wide Nigerian curriculum subject catalog
        $this->call(SubjectSeeder::class);

        // Seeding the system-wide common fee type catalog
        $this->call(FeeTypeSeeder::class);

        // Seeding the default grading systems and scales
        $this->call(GradingSystemSeeder::class);

        // Seeding the system-wide student trait catalogue
        $this->call(StudentTraitSeeder::class);

        // Seeding the default subscription plans
        $this->call(PlanSeeder::class);

        // Seeding the default support ticket categories
        $this->call(TicketCategorySeeder::class);

        // Seed the platform super admin user
        setPermissionsTeamId(null);

        // Credentials come from the environment so none are committed to the repository.
        $email = env('SUPER_ADMIN_EMAIL');

        if (blank($email)) {
            $this->command->warn('SUPER_ADMIN_EMAIL is not set: skipping the platform super admin.');

            return;
        }

        $password = env('SUPER_ADMIN_PASSWORD') ?: Str::password(20);

        $superAdmin = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('SUPER_ADMIN_NAME', 'Platform Super Admin'),
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'is_platform_staff' => true,
            ]
        );

        $superAdmin->syncRoles([PlatformRole::SUPER_ADMIN->value]);

        $this->command->info("Platform super admin seeded: {$email}");

        if (blank(env('SUPER_ADMIN_PASSWORD'))) {
            $this->command->warn("Generated password (shown once): {$password}");
        }
    }
}
