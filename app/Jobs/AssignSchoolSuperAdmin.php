<?php

namespace App\Jobs;

use App\Enums\SchoolRoleEnum;
use App\Models\School;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AssignSchoolSuperAdmin implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected School $school
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Check if the school has a super_admin_id
        if (! $this->school->super_admin_id) {
            return;
        }

        // Run within the school's tenant context
        $this->school->run(function () {
            // Store current team_id to restore later
            $sessionTeamId = getPermissionsTeamId();

            // Set the school's ID as the current team context for permissions
            setPermissionsTeamId($this->school->id);

            try {
                // Find the super-admin user
                /** @var \App\Models\User|null $admin */
                $admin = User::query()->find($this->school->super_admin_id);

                if ($admin) {
                    // Remove any existing super-admin role from other users
                    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $existingAdmins */
                    $existingAdmins = User::role(SchoolRoleEnum::SCHOOL_ADMIN->value)->get();

                    // Revoke role from all other users except the designated admin
                    foreach ($existingAdmins as $existingAdmin) {
                        if ($existingAdmin->id !== $admin->id) {
                            $existingAdmin->removeRole(SchoolRoleEnum::SCHOOL_ADMIN->value);
                        }
                    }

                    // Assign the school-admin role to the owner for full access
                    if (! $admin->hasRole(SchoolRoleEnum::SCHOOL_ADMIN->value)) {
                        $admin->assignRole(SchoolRoleEnum::SCHOOL_ADMIN->value);
                    }
                }
            } finally {
                // Always restore the original session team_id
                setPermissionsTeamId($sessionTeamId);
            }
        });
    }
}
