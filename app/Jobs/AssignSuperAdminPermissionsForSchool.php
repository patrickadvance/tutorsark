<?php

namespace App\Jobs;

use App\Enums\PermissionEnum;
use App\Enums\SchoolRoleEnum;
use App\Models\Role;
use App\Models\School;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AssignSuperAdminPermissionsForSchool implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(protected School $school) {}

    /**
     * Execute the job.
     *
     * Assigns every permission defined in PermissionEnum to the school's
     * super-admin role so that the school owner has full access out of the box.
     */
    public function handle(): void
    {
        $this->school->run(function () {
            $sessionTeamId = getPermissionsTeamId();

            setPermissionsTeamId($this->school->id);

            try {
                $role = Role::where('name', SchoolRoleEnum::SUPER_ADMIN->value)
                    ->where('guard_name', 'web')
                    ->first();

                if (! $role) {
                    return;
                }

                $permissions = array_column(PermissionEnum::cases(), 'value');

                $role->syncPermissions($permissions);
            } finally {
                setPermissionsTeamId($sessionTeamId);
            }
        });
    }
}
