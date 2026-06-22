<?php

use App\Enums\SchoolRole;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use Database\Factories\DepartmentFactory;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $this->school = School::factory()->create();
    tenancy()->initialize($this->school);

    $this->department = DepartmentFactory::new()->create();
});

afterEach(function () {
    tenancy()->end();
});

it('sets the department hod_id when the HOD role is assigned', function () {
    $user = User::factory()->create();
    $role = Role::findByName(SchoolRole::HOD->value);

    $user->assignContextRole($role, $this->department);

    expect($this->department->fresh()->hod_id)->toBe($user->id);
});

it('clears the department hod_id when the HOD role is revoked', function () {
    $user = User::factory()->create();
    $role = Role::findByName(SchoolRole::HOD->value);

    $user->assignContextRole($role, $this->department);
    $user->removeContextRole($role, $this->department);

    expect($this->department->fresh()->hod_id)->toBeNull();
});

it('updates the department hod_id when the HOD role is reassigned to a new user', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $role = Role::findByName(SchoolRole::HOD->value);

    $first->assignContextRole($role, $this->department);
    $first->removeContextRole($role, $this->department);
    $second->assignContextRole($role, $this->department);

    expect($this->department->fresh()->hod_id)->toBe($second->id);
});
