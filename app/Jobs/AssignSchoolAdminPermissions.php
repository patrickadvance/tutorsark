<?php

namespace App\Jobs;

use App\Enums\SchoolRoleEnum;
use App\Models\Role;
use App\Models\School;
use App\Support\PermissionRegistry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AssignSchoolAdminPermissions implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(protected School $school) {}

    /**
     * Execute the job.
     *
     * Assigns every permission defined in PermissionRegistry to the school's
     * school-admin role so that the school owner has full access out of the box.
     */
    public function handle(): void
    {
        $this->school->run(function () {
            $sessionTeamId = getPermissionsTeamId();

            setPermissionsTeamId($this->school->id);

            try {
                $role = Role::where('name', SchoolRoleEnum::SCHOOL_ADMIN->value)
                    ->where('guard_name', 'web')
                    ->first();

                if (! $role) {
                    return;
                }

                $permissions = PermissionRegistry::schoolAssignableValues();

                $role->syncPermissions($permissions);
            } finally {
                setPermissionsTeamId($sessionTeamId);
            }
        });
    }
}
