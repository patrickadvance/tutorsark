<?php

namespace App\Support;

use App\Enums\SchoolRole;
use App\Support\RolePermissions\School\AdminPermissions;
use App\Support\RolePermissions\School\AssistantClassTeacherPermissions;
use App\Support\RolePermissions\School\BursarPermissions;
use App\Support\RolePermissions\School\ClassTeacherPermissions;
use App\Support\RolePermissions\School\CounselorPermissions;
use App\Support\RolePermissions\School\DriverPermissions;
use App\Support\RolePermissions\School\DivisionHeadPermissions;
use App\Support\RolePermissions\School\GuardianPermissions;
use App\Support\RolePermissions\School\HodPermissions;
use App\Support\RolePermissions\School\LibrarianPermissions;
use App\Support\RolePermissions\School\SecretaryPermissions;
use App\Support\RolePermissions\School\StaffPermissions;
use App\Support\RolePermissions\School\StudentPermissions;
use App\Support\RolePermissions\School\SubjectHeadPermissions;
use App\Support\RolePermissions\School\SubjectTeacherPermissions;


/**
 * Registry of default permission sets for each school system role.
 *
 * SCHOOL_ADMIN is excluded — it receives all school-assignable permissions
 * via AssignSchoolAdminPermissions and is always kept in sync there.
 *
 * Each role is delegated to a dedicated RolePermissionSet class, keeping
 * this registry thin and each permission set independently maintainable.
 */
class SchoolRolePermissionMap
{
    /**
     * Get the default permission values for the given role.
     *
     * @return list<string>
     */
    public static function for(SchoolRole $role): array
    {
        $set = static::map()[$role->value] ?? null;

        if (! $set) {
            return [];
        }

        return array_map(fn ($case) => $case->value, $set->permissions());
    }

    /**
     * Map of role string values to their RolePermissionSet instances.
     *
     * @return array<string, \App\Contracts\RolePermissionSet >
     */
    public static function map(): array
    {
        return [
            SchoolRole::ADMIN->value                   => new AdminPermissions(),
            SchoolRole::BURSAR->value                  => new BursarPermissions(),
            SchoolRole::HOD->value                     => new HodPermissions(),
            SchoolRole::DIVISION_HEAD->value           => new DivisionHeadPermissions(),
            SchoolRole::CLASS_TEACHER->value           => new ClassTeacherPermissions(),
            SchoolRole::SUBJECT_HEAD->value            => new SubjectHeadPermissions(),
            SchoolRole::SUBJECT_TEACHER->value         => new SubjectTeacherPermissions(),
            SchoolRole::ASSISTANT_CLASS_TEACHER->value => new AssistantClassTeacherPermissions(),
            SchoolRole::LIBRARIAN->value               => new LibrarianPermissions(),
            SchoolRole::COUNSELOR->value               => new CounselorPermissions(),
            SchoolRole::SECRETARY->value               => new SecretaryPermissions(),
            SchoolRole::DRIVER->value                  => new DriverPermissions(),
            SchoolRole::STUDENT->value                 => new StudentPermissions(),
            SchoolRole::GUARDIAN->value                => new GuardianPermissions(),
            SchoolRole::STAFF->value                   => new StaffPermissions(),
        ];
    }
}
