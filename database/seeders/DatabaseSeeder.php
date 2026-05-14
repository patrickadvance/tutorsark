<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Enums\PlatformRole;
use Database\Seeders\Auth\Passport\ClientSeeder;
use Database\Seeders\CityWeatherSeeder;
use Database\Seeders\FeeTypeSeeder;
use Database\Seeders\GradingSystemSeeder;
use Database\Seeders\InputTypeSeeder;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StudentTraitSeeder;
use Database\Seeders\SubjectSeeder;
use Database\Seeders\TicketCategorySeeder;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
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

        // Create a personal access client using Laravel Passport if it doesn't exist
        $this->call(ClientSeeder::class);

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

        $superAdmin = User::updateOrCreate(
            ['email' => 'patrickadvance@gmail.com'],
            [
                'name'              => 'Patrick Duruamadi',
                'password'          => Hash::make('Adv@nce0608'),
                'email_verified_at' => now(),
                'is_platform_staff' => true,
            ]
        );

        $superAdmin->syncRoles([PlatformRole::SUPER_ADMIN->value]);

        $this->command->info('
            Platform super admin seeded: Patrick Duruamadi <patrickadvance@gmail.com> 
            with password "Adv@nce0608". Please change this password immediately after 
            logging in.
        ');
    }
}
