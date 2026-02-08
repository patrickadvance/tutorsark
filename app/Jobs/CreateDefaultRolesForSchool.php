<?php

namespace App\Jobs;

use App\Enums\SchoolRoleEnum;
use App\Models\Role;
use App\Models\School;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CreateDefaultRolesForSchool implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(protected School $school)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Run within the school's tenant context
        $this->school->run(function () {
            // Store current team_id to restore later
            $sessionTeamId = getPermissionsTeamId();

            // Set the school's ID as the current team context for permissions
            setPermissionsTeamId($this->school->id);

            try {
                // Get all roles from the enum
                $roles = SchoolRoleEnum::cases();

                // Create each role for the school
                foreach ($roles as $roleEnum) {
                    // Skip super-admin role as it's typically for the main application
                    if ($roleEnum === SchoolRoleEnum::SUPER_ADMIN) {
                        continue;
                    }

                    Role::firstOrCreate(
                        [
                            'name' => $roleEnum->value,
                            'guard_name' => 'web',
                        ],
                        [
                            'name' => $roleEnum->value,
                            'guard_name' => 'web',
                            'description' => $roleEnum->description(),
                        ]
                    );
                }
            } finally {
                // Always restore the original session team_id
                setPermissionsTeamId($sessionTeamId);
            }
        });
    }
}
