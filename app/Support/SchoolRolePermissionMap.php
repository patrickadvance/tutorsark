<?php

namespace App\Support;

use App\Enums\SchoolRoleEnum;
use App\Support\RolePermissions\AdminPermissions;
use App\Support\RolePermissions\AssistantClassTeacherPermissions;
use App\Support\RolePermissions\BursarPermissions;
use App\Support\RolePermissions\ClassTeacherPermissions;
use App\Support\RolePermissions\CounselorPermissions;
use App\Support\RolePermissions\DivisionHeadPermissions;
use App\Support\RolePermissions\GuardianPermissions;
use App\Support\RolePermissions\HodPermissions;
use App\Support\RolePermissions\LibrarianPermissions;
use App\Support\RolePermissions\SecretaryPermissions;
use App\Support\RolePermissions\StaffPermissions;
use App\Support\RolePermissions\StudentPermissions;
use App\Support\RolePermissions\SubjectHeadPermissions;
use App\Support\RolePermissions\SubjectTeacherPermissions;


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
    public static function for(SchoolRoleEnum $role): array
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
            SchoolRoleEnum::ADMIN->value                   => new AdminPermissions(),
            SchoolRoleEnum::BURSAR->value                  => new BursarPermissions(),
            SchoolRoleEnum::HOD->value                     => new HodPermissions(),
            SchoolRoleEnum::DIVISION_HEAD->value           => new DivisionHeadPermissions(),
            SchoolRoleEnum::CLASS_TEACHER->value           => new ClassTeacherPermissions(),
            SchoolRoleEnum::SUBJECT_HEAD->value            => new SubjectHeadPermissions(),
            SchoolRoleEnum::SUBJECT_TEACHER->value         => new SubjectTeacherPermissions(),
            SchoolRoleEnum::ASSISTANT_CLASS_TEACHER->value => new AssistantClassTeacherPermissions(),
            SchoolRoleEnum::LIBRARIAN->value               => new LibrarianPermissions(),
            SchoolRoleEnum::COUNSELOR->value               => new CounselorPermissions(),
            SchoolRoleEnum::SECRETARY->value               => new SecretaryPermissions(),
            SchoolRoleEnum::STUDENT->value                 => new StudentPermissions(),
            SchoolRoleEnum::GUARDIAN->value                => new GuardianPermissions(),
            SchoolRoleEnum::STAFF->value                   => new StaffPermissions(),
        ];
    }
}
