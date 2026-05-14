<?php

namespace App\Jobs;

use App\Enums\SchoolRole;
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
                foreach (SchoolRole::cases() as $roleEnum) {
                    if ($roleEnum === SchoolRole::SCHOOL_ADMIN) {
                        continue;
                    }

                    $permissions = SchoolRolePermissionMap::for($roleEnum);

                    if (empty($permissions)) {
                        continue;
                    }

                    $role = Role::query()->where('name', $roleEnum->value)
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
