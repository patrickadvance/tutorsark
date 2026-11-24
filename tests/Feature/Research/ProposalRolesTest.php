<?php

/**
 * Role model from the research proposal (NIST RBAC): Super-Admin (platform), School Admin,
 * Head Teacher, Teacher, Parent and Pupil.
 */

use App\Enums\PlatformRole;
use App\Enums\PortalEnum;
use App\Enums\SchoolRole;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Support\PortalRoleMap;
use App\Support\SchoolRolePermissionMap;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

/**
 * Create a user holding the given system role in the given school.
 */
function userWithSchoolRole(School $school, SchoolRole $role): User
{
    $user = User::factory()->create();

    tenancy()->initialize($school);
    setPermissionsTeamId($school->id);
    $user->assignRole($role->value);

    return $user;
}

it('defines every proposal role by its proposal name', function () {
    expect(PlatformRole::SUPER_ADMIN->value)->toBe('super-admin')
        ->and(SchoolRole::SCHOOL_ADMIN->value)->toBe('school-admin')
        ->and(SchoolRole::HEAD_TEACHER->value)->toBe('head-teacher')
        ->and(SchoolRole::TEACHER->value)->toBe('teacher')
        ->and(SchoolRole::PARENT->value)->toBe('parent')
        ->and(SchoolRole::PUPIL->value)->toBe('pupil')
        ->and(SchoolRole::tryFrom('student'))->toBeNull()
        ->and(SchoolRole::tryFrom('guardian'))->toBeNull();
});

it('creates the proposal roles for every new school', function () {
    $school = School::factory()->create();

    $names = Role::withoutGlobalScopes()->where('school_id', $school->id)->pluck('name')->all();

    expect($names)->toContain('school-admin', 'head-teacher', 'teacher', 'parent', 'pupil')
        ->not->toContain('student', 'guardian');
});

it('routes each proposal role to its portal', function (SchoolRole $role, PortalEnum $portal) {
    expect(PortalRoleMap::portalForRole($role->value))->toBe($portal);
})->with([
    'school admin' => [SchoolRole::SCHOOL_ADMIN, PortalEnum::ADMIN],
    'head teacher' => [SchoolRole::HEAD_TEACHER, PortalEnum::TEACHER],
    'teacher' => [SchoolRole::TEACHER, PortalEnum::TEACHER],
    'parent' => [SchoolRole::PARENT, PortalEnum::GUARDIAN],
    'pupil' => [SchoolRole::PUPIL, PortalEnum::STUDENT],
]);

it('lets a teacher record attendance and scores but not enrol pupils or see fees', function () {
    $teacher = userWithSchoolRole(School::factory()->create(), SchoolRole::TEACHER);

    foreach (['attendance.create', 'scores.create', 'student-profiles.view'] as $permitted) {
        expect($teacher->hasPermissionTo($permitted))->toBeTrue("teacher should have {$permitted}");
    }

    foreach (['student-profiles.create', 'academic-students.delete', 'invoices.view', 'student-results.edit'] as $forbidden) {
        expect($teacher->hasPermissionTo($forbidden))->toBeFalse("teacher must not have {$forbidden}");
    }
});

it('gives the head teacher school-wide academic control without finance or administration', function () {
    $permissions = SchoolRolePermissionMap::for(SchoolRole::HEAD_TEACHER);
    $teacherPermissions = SchoolRolePermissionMap::for(SchoolRole::TEACHER);

    expect(array_diff($teacherPermissions, $permissions))->toBe([])
        ->and(count($permissions))->toBeGreaterThan(count($teacherPermissions))
        ->and(collect($permissions)->filter(fn (string $permission) => Str::startsWith($permission, ['invoices', 'payments', 'fee-', 'roles', 'users', 'permissions'])))
        ->toBeEmpty();
});

it('keeps parent and pupil read only', function (SchoolRole $role) {
    $writable = collect(SchoolRolePermissionMap::for($role))
        ->reject(fn (string $permission) => Str::endsWith($permission, '.view') || $permission === 'profiles.edit');

    expect($writable->all())->toBe([]);
})->with([SchoolRole::PARENT, SchoolRole::PUPIL]);
