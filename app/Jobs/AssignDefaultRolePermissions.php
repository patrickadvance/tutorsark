<?php

namespace App\Jobs;

use App\Enums\SchoolRoleEnum;
use App\Models\Role;
use App\Models\School;
use App\Support\SchoolRolePermissionMap;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AssignDefaultRolePermissions implements ShouldQueue
{
    use Queueable;

    public function __construct(protected School $school) {}

    /**
     * Assign each system role its default permission set as defined in
     * SchoolRolePermissionMap. SCHOOL_ADMIN is skipped — it is handled
     * by AssignSchoolAdminPermissions.
     */
    public function handle(): void
    {
        $this->school->run(function () {
            $sessionTeamId = getPermissionsTeamId();

            setPermissionsTeamId($this->school->id);

            try {
                foreach (SchoolRoleEnum::cases() as $roleEnum) {
                    if ($roleEnum === SchoolRoleEnum::SCHOOL_ADMIN) {
                        continue;
                    }

                    $permissions = SchoolRolePermissionMap::for($roleEnum);

                    if (empty($permissions)) {
                        continue;
                    }

                    $role = Role::where('name', $roleEnum->value)
                        ->where('guard_name', 'web')
                        ->first();

                    if (! $role) {
                        continue;
                    }

                    $role->syncPermissions($permissions);
                }
            } finally {
                setPermissionsTeamId($sessionTeamId);
            }
        });
    }
}
